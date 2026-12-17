<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => '2020 Toyota Corolla',
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'manufacture_year' => 2020,
            'price' => 9500000,
            'mileage' => 34000,
            'fuel_type' => 'Petrol',
            'transmission' => 'Automatic',
            'body_type' => 'Sedan',
            'location' => 'Colombo',
            'primary_image_url' => 'https://example.com/corolla.jpg',
            'status' => 'Available',
        ];
    }
}
