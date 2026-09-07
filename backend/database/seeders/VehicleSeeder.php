<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vehicle;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        // Clear any previous records
        Vehicle::truncate();

        $vehicles = [
            [
                'title' => '2019 Toyota Premio 1.5 F EX Package',
                'brand' => 'Toyota',
                'model' => 'Premio',
                'manufacture_year' => 2019,
                'price' => 12800000,
                'mileage' => 42000,
                'fuel_type' => 'Petrol',
                'transmission' => 'Automatic',
                'engine_capacity_cc' => 1500,
                'body_type' => 'Sedan',
                'location' => 'Colombo 07',
                'description' => "Auction Grade 4.5 imported directly from Japan. 1st registered owner with sterling aftercare records. Push start, dual power seats, lane departure alert, and original alloy wheels.",
                'features' => ['Push Start', 'Electric Seats', 'Safety Sense', 'Reverse Camera', 'Dual Multifunction'],
                'primary_image_url' => 'https://images.unsplash.com/photo-1621007947382-bb3c3994e3fb?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&w=1200&q=80',
                    'https://images.unsplash.com/photo-1486006920555-c77dce18193b?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'Available',
            ],
            [
                'title' => '2020 Honda Vezel e:HEV Z Sensing',
                'brand' => 'Honda',
                'model' => 'Vezel',
                'manufacture_year' => 2020,
                'price' => 14500000,
                'mileage' => 31000,
                'fuel_type' => 'Hybrid',
                'transmission' => 'Automatic',
                'engine_capacity_cc' => 1500,
                'body_type' => 'SUV',
                'location' => 'Kandy',
                'description' => "Top-spec Z Grade with dual-motor e:HEV system. Excellent hybrid battery health score (94%). Equipped with Honda Sensing radar, half leather upholstery, and panoramic glass roof.",
                'features' => ['Honda Sensing', 'Adaptive Cruise', 'Heated Seats', 'Wireless Charger', 'Apple CarPlay'],
                'primary_image_url' => 'https://images.unsplash.com/photo-1533473359331-0135ef1b58bf?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'Available',
            ],
            [
                'title' => '2018 Suzuki Swift RS Turbo Safety Package',
                'brand' => 'Suzuki',
                'model' => 'Swift',
                'manufacture_year' => 2018,
                'price' => 8400000,
                'mileage' => 56000,
                'fuel_type' => 'Petrol',
                'transmission' => 'Automatic',
                'engine_capacity_cc' => 1000,
                'body_type' => 'Hatchback',
                'location' => 'Gampaha',
                'description' => "Boosterjet 1.0L Turbo engine offering dynamic acceleration and great fuel efficiency. Paddle shifts, dual sensor brake support, 6 airbags, and factory RS styling.",
                'features' => ['Paddle Shift', 'Safety Package', 'Factory Alloys', 'Keyless Entry', 'LED Headlamps'],
                'primary_image_url' => 'https://images.unsplash.com/photo-1541899481282-d53bffe3c35d?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1580273916550-e323be2ae537?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'Available',
            ],
        ];

        foreach ($vehicles as $item) {
            Vehicle::create($item);
        }
    }
}
