<?php

namespace App\Services;

use App\Models\StorefrontOrder;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class SandboxDomain
{
    public function access(StorefrontOrder $order): Builder
    {
        return DB::table('sandbox_domain_access')->where('order_id', $order->id);
    }

    public function role(StorefrontOrder $order, int $user): string
    {
        abort_unless($order->isSandboxDomain(), 404);
        if ($order->domainOwnerId() === $user) {
            return 'owner';
        }

        $role = $this->access($order)->where('user_id', $user)
            ->where(fn (Builder $query): Builder => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->value('role');
        abort_unless($role, 404);

        return $role;
    }

    public function change(Request $request, StorefrontOrder $order): string
    {
        $user = (int) $request->user()->getKey();
        $role = $this->role($order, $user);
        $action = $request->string('action')->toString();
        if (in_array($role, ['invite', 'transfer'], true)) {
            abort_unless(in_array($action, ['accept', 'decline'], true), 403);

            return $this->respond($order, $user, $role, $action);
        }
        abort_unless($role === 'owner', 403);
        if ($action === 'revoke') {
            $request->validate(['user' => ['required', 'integer']]);
            $this->access($order)->where('user_id', $request->integer('user'))->delete();

            return 'Acceso o invitación retirados.';
        }
        abort_unless(in_array($action, ['invite', 'transfer'], true), 422);

        return $this->invite($request, $order, $action);
    }

    private function invite(Request $request, StorefrontOrder $order, string $action): string
    {
        $request->validate(['email' => ['required', 'email:rfc', 'max:254']]);
        $target = User::where('email', Str::lower($request->email))->first();
        if (! $target || $target->id === $order->domainOwnerId()) {
            throw ValidationException::withMessages(['email' => 'Elegí otra cuenta existente de Hostino.']);
        }
        if ($action === 'transfer') {
            $request->validate(['confirmed' => ['accepted'], 'domain' => ['required', Rule::in([$order->domain])]]);
            $this->access($order)->where('role', 'transfer')->delete();
        }
        $this->access($order)->where('expires_at', '<=', now())->delete();
        if ($this->access($order)->where('user_id', $target->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Retirá el acceso anterior antes de volver a invitar a esta cuenta.']);
        }
        if ($this->access($order)->count() >= 20) {
            throw ValidationException::withMessages(['email' => 'Alcanzaste el límite de 20 accesos.']);
        }
        DB::table('sandbox_domain_access')->insert([
            'order_id' => $order->id, 'user_id' => $target->id, 'role' => $action, 'expires_at' => now()->addDays(7),
        ]);

        return 'Invitación disponible en Mis dominios de la otra cuenta durante 7 días. No se envía correo.';
    }

    private function respond(StorefrontOrder $order, int $user, string $role, string $action): string
    {
        $entry = $this->access($order)->where('user_id', $user);
        if ($action === 'decline') {
            $entry->delete();

            return 'Invitación rechazada.';
        }
        if ($role === 'transfer') {
            $order->update(['domain_owner_id' => $user]);
            $this->access($order)->delete();

            return 'Ahora sos titular del dominio de prueba. El pedido y la facturación conservan su cuenta original.';
        }
        $entry->update(['role' => 'viewer', 'expires_at' => null]);

        return 'Ya podés consultar el dominio compartido.';
    }
}
