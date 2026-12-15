<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class HostedSite extends Model
{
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
