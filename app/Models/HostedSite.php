<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class HostedSite extends Model
{
    public static function forAccount(Request $request): Builder
    {
        return self::query()->where('user_id', $request->user()->getKey())
            ->where('email', $request->user()->email);
    }

    public static function selected(Request $request): self
    {
        return self::forAccount($request)->findOrFail($request->session()->get('hosting.site_id', ''));
    }

    public function allowsManagedDns(): bool
    {
        return $this->hasPaidHosting() && str_starts_with((string) $this->stripe_session_id, 'cs_live_');
    }

    public function hasPaidHosting(): bool
    {
        return $this->status === 'active' && $this->stripe_subscription_id !== null;
    }

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'revision' => 'integer',
            'delivered_revision' => 'integer',
            'checkout_expires_at' => 'immutable_datetime',
        ];
    }
}
