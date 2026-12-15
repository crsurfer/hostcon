<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

final class ManagedDnsZone extends Model
{
    use HasUlids;

    protected $guarded = [];
}
