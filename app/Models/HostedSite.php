<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class HostedSite extends Model
{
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
