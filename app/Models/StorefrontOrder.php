<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

final class StorefrontOrder extends Model
{
    use HasUlids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'checkout_expires_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'domain_expires_at' => 'immutable_datetime',
        ];
    }
}
