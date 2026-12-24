<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\RecoverPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

use function Illuminate\Support\defer;

final class PasswordRecoveryController extends Controller
{
    public function show(?string $token = null): Response
    {
        abort_unless(RecoverPassword::available(), 404);

        return response()->view('password-recovery', compact('token'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function send(Request $request): RedirectResponse
    {
        abort_unless(RecoverPassword::available(), 404);
        $email = $this->email($request);

        defer(static function () use ($email): void {
            try {
                Password::sendResetLink(['email' => $email], static function (User $user, string $token): void {
                    $user->notify(new RecoverPassword($token));
                });
            } catch (Throwable $exception) {
                Log::error('Hostino password recovery delivery failed', ['exception_type' => $exception::class]);
            }
        });

        return redirect()->route('password.request')->with('recovery_requested', true);
    }

    public function reset(Request $request, AccountController $accounts): RedirectResponse
    {
        abort_unless(RecoverPassword::available(), 404);
        $email = $this->email($request);
        $token = $request->validate(['token' => ['required', 'string', 'max:128']])['token'];
        $password = $accounts->validatedPassword($request);

        $result = DB::transaction(static function () use ($email, $token, $password): string {
            User::where('email', $email)->lockForUpdate()->first();

            return Password::reset(compact('email', 'token', 'password'), static function (User $user, string $password): void {
                $user->email_verified_at ??= now();
                $user->replacePassword($password);
                event(new PasswordReset($user));
            });
        });

        if ($result !== Password::PasswordReset) {
            return redirect()->route('password.request')->withErrors(['email' => 'El enlace venció o no es válido. Pedí otro enlace.']);
        }

        $request->session()->forget('google');

        return redirect()->route('login')->with('password_reset', true);
    }

    private function email(Request $request): string
    {
        return Str::lower($request->validate(['email' => ['required', 'string', 'email:rfc', 'max:254']], [
            'email.email' => 'Ingresá un correo válido.',
        ])['email']);
    }
}
