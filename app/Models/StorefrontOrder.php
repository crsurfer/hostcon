<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

final class StorefrontOrder extends Model
{
    use HasUlids;

    protected $guarded = [];

    public function isSandboxDomain(): bool
    {
        return $this->status === 'paid' && $this->domain_expires_at !== null
            && str_starts_with((string) $this->stripe_session_id, 'cs_test_');
    }

    public function domainOwnerId(): int
    {
        return (int) ($this->domain_owner_id ?? $this->user_id);
    }

    protected function casts(): array
    {
        return [
            'domain_settings' => 'array',
            'checkout_expires_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'domain_expires_at' => 'immutable_datetime',
        ];
    }
}
