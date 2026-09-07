<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'features' => 'array',
        'gallery_images' => 'array',
        'price' => 'float',
        'mileage' => 'integer',
        'manufacture_year' => 'integer',
    ];
}
