<?php

namespace App\Http\Controllers;

use App\Models\HostedSite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AccountController extends Controller
{
    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim($request->string('email')->toString()))]);
        $account = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
            'terms' => ['accepted'],
        ], ['password.min' => 'La contraseña debe tener al menos 8 caracteres.']);
        $user = User::query()->create([
            'name' => $account['name'], 'email' => $account['email'], 'password' => $account['password'],
        ]);

        return $this->signIn($request, $user);
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim($request->string('email')->toString()))]);
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        $request->session()->forget('google_recent_until');
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'El correo o la contraseña no coinciden.']);
        }

        return $this->entered($request);
    }

    public function validatedPassword(Request $request): string
    {
        return $request->validate(['password' => ['required', 'string', 'min:8', 'max:72', 'confirmed']], [
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ])['password'];
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->google_id || $request->session()->get('google_recent_until', 0) < now()->timestamp) {
            $request->validate(['current_password' => ['required', 'string', 'current_password']], [
                'current_password.current_password' => 'El correo o la contraseña no coinciden.',
            ]);
        }

        $password = $this->validatedPassword($request);
        DB::transaction(fn () => $user->replacePassword($password));
        $request->session()->forget('google_recent_until');
        $request->session()->regenerate(true);

        return redirect()->route('dashboard.account', 'profile')->with('password_saved', true);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function signIn(Request $request, User $user, bool $viaGoogle = false): RedirectResponse
    {
        Auth::login($user);
        if ($viaGoogle) {
            $request->session()->put('google_recent_until', now()->addMinutes(10)->timestamp);
        }

        return $this->entered($request);
    }

    private function entered(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget(['hosting.site_id', 'google']);
        if ($request->user()->email_verified_at) {
            $siteId = HostedSite::forAccount($request)->orderByDesc('updated_at')->value('id');
            if ($siteId) {
                $request->session()->put('hosting.site_id', $siteId);
            }
        }

        $destination = $request->session()->pull('url.intended');
        if (is_string($destination) && (str_starts_with($destination, url('/acceso').'/')
            || str_starts_with($destination, route('dashboard').'/'))) {
            return redirect()->to($destination);
        }

        return redirect()->route($request->session()->has('storefront.cart') ? 'storefront.review' : 'dashboard');
    }
}
