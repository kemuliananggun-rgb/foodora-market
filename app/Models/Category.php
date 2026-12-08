<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'icon_path',
        'commission_rate',
    ];

    protected $casts = [
        'commission_rate' => 'float',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}