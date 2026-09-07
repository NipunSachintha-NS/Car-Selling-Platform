<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VehicleStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_publish_a_vehicle(): void
    {
        $this->postJson('/api/vehicles', $this->validVehicleData())
            ->assertUnauthorized();
    }

    public function test_authenticated_admin_can_publish_a_vehicle(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/vehicles', $this->validVehicleData())
            ->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.title', '2020 Toyota Corolla');

        $this->assertDatabaseHas('vehicles', [
            'title' => '2020 Toyota Corolla',
            'price' => 1250000,
            'mileage' => 34000,
        ]);
    }

    public function test_non_admin_user_cannot_publish_a_vehicle(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'staff']));

        $this->postJson('/api/vehicles', $this->validVehicleData())
            ->assertForbidden();
    }

    public function test_publish_requires_core_vehicle_details(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/vehicles', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'title',
                'brand',
                'model',
                'price',
                'mileage',
                'primary_image_url',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validVehicleData(): array
    {
        return [
            'title' => '2020 Toyota Corolla',
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'manufacture_year' => 2020,
            'price' => 1250000,
            'mileage' => 34000,
            'fuel_type' => 'Petrol',
            'transmission' => 'Automatic',
            'engine_capacity_cc' => 1500,
            'body_type' => 'Sedan',
            'location' => 'Colombo',
            'description' => 'Good condition',
            'features' => ['Push Start', 'Reverse Camera'],
            'primary_image_url' => 'https://example.com/corolla.jpg',
            'status' => 'Available',
        ];
    }
}
