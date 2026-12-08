<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    protected $fillable = [
        'name',
        'code',
        'service_type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
