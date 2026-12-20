<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'El correo o la contraseña no coinciden.']);
        }

        return $this->entered($request);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function signIn(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);

        return $this->entered($request);
    }

    private function entered(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget(['hosting.site_id', 'google']);

        $destination = $request->session()->pull('url.intended');
        if (is_string($destination) && (str_starts_with($destination, url('/acceso').'/')
            || str_starts_with($destination, route('dashboard').'/'))) {
            return redirect()->to($destination);
        }

        return redirect()->route($request->session()->has('storefront.cart') ? 'storefront.review' : 'dashboard');
    }
}
