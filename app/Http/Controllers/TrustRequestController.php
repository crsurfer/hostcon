<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class TrustRequestController extends Controller
{
    public function privacy(Request $request): RedirectResponse
    {
        return $this->save($request, 'privacy');
    }

    public function security(Request $request): RedirectResponse
    {
        return $this->save($request, 'security');
    }

    private function save(Request $request, string $category): RedirectResponse
    {
        $validator = Validator::make($request->only('email', 'message'), [
            'email' => ['required', 'email:rfc', 'max:254'],
            'message' => ['required', 'string', 'min:15', 'max:3500'],
        ], [
            'email.required' => 'Ingresá un correo para poder responderte.',
            'email.email' => 'Ingresá un correo válido.',
            'email.max' => 'El correo debe tener como máximo 254 caracteres.',
            'message.required' => 'Describí tu solicitud.',
            'message.string' => 'Ingresá tu solicitud como texto.',
            'message.min' => 'Incluí al menos 15 caracteres para describir tu solicitud.',
            'message.max' => 'El mensaje debe tener como máximo 3500 caracteres.',
        ]);
        $return = redirect()->to(route($category).'#contacto');

        if ($validator->fails()) {
            return $return->withErrors($validator);
        }

        $data = $validator->validated();
        $id = (string) Str::ulid();
        DB::table('trust_requests')->insert([
            'id' => $id,
            'category' => $category,
            'email' => Crypt::encryptString($data['email']),
            'message' => Crypt::encryptString($data['message']),
            'created_at' => now(),
        ]);

        return $return->with('trust_reference', $id);
    }
}
