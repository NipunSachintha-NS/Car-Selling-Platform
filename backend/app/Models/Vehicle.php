<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'brand',
        'model',
        'manufacture_year',
        'price',
        'mileage',
        'fuel_type',
        'transmission',
        'engine_capacity_cc',
        'body_type',
        'location',
        'description',
        'features',
        'primary_image_url',
        'gallery_images',
        'status',
    ];

    protected $casts = [
        'features' => 'array',
        'gallery_images' => 'array',
        'price' => 'float',
        'mileage' => 'integer',
        'manufacture_year' => 'integer',
    ];
}
