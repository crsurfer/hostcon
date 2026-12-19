<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class GoogleAuthController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        abort_unless(filled(config('services.google.client_id')) && filled(config('services.google.client_secret')), 404);
        $state = Str::random(64);
        $request->session()->forget('google.pending');
        $request->session()->put('google.flow', ['state' => $state, 'expires' => now()->addMinutes(10)->timestamp]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => route('google.callback'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request, AccountController $accounts): RedirectResponse
    {
        $flow = $request->session()->pull('google.flow');
        if (! $flow || $flow['expires'] < now()->timestamp || ! is_string($request->query('state'))
            || ! hash_equals($flow['state'], $request->query('state')) || ! is_string($request->query('code'))
            || blank($request->query('code'))) {
            return $this->failed();
        }

        try {
            $token = Http::asForm()->timeout(10)->withoutRedirecting()->post('https://oauth2.googleapis.com/token', [
                'code' => $request->query('code'),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => route('google.callback'),
                'grant_type' => 'authorization_code',
            ]);
            if (! $token->successful() || ! is_string($token->json('access_token')) || blank($token->json('access_token'))) {
                return $this->failed();
            }

            $profile = Http::withToken($token->json('access_token'))->timeout(10)->withoutRedirecting()
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (ConnectionException) {
            return $this->failed();
        }

        $id = $profile->json('sub');
        $email = $profile->json('email');
        if (! $profile->successful() || $profile->json('email_verified') !== true || ! is_string($id)
            || blank($id) || strlen($id) > 255 || ! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->failed();
        }

        $user = User::where('google_id', $id)->first();
        if ($user) {
            return $accounts->signIn($request, $user);
        }

        $email = Str::lower($email);
        if (User::where('email', $email)->exists()) {
            return redirect()->route('login')->withErrors(['email' => 'Ya tenés una cuenta con este correo. Ingresá con tu contraseña.']);
        }

        $request->session()->put('google.pending', [
            'id' => $id, 'email' => $email, 'expires' => now()->addMinutes(10)->timestamp,
            'name' => Str::limit((string) $profile->json('name', Str::before($email, '@')), 100, ''),
        ]);

        return redirect()->route('google.confirm');
    }

    public function confirm(Request $request): Response|RedirectResponse
    {
        $google = $request->session()->get('google.pending');
        if (! $google || $google['expires'] < now()->timestamp) {
            return $this->failed();
        }

        return response()->view('account-access', ['registering' => true, 'google' => $google])->header('Cache-Control', 'no-store');
    }

    public function register(Request $request, AccountController $accounts): RedirectResponse
    {
        $request->validate(['terms' => ['accepted']], ['terms.accepted' => 'Aceptá los términos para crear tu cuenta.']);
        $google = $request->session()->pull('google.pending');
        if (! $google || $google['expires'] < now()->timestamp) {
            return $this->failed();
        }

        $user = new User(['name' => $google['name'], 'email' => $google['email'], 'password' => Str::random(64)]);
        $user->google_id = $google['id'];
        $user->email_verified_at = now();
        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            return $this->failed();
        }

        return $accounts->signIn($request, $user);
    }

    private function failed(): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => 'No pudimos completar el acceso con Google. Volvé a intentarlo.']);
    }
}
