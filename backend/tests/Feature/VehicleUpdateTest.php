<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VehicleUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_update_a_vehicle(): void
    {
        $vehicle = $this->createVehicle();

        $this->patchJson("/api/vehicles/{$vehicle->id}", [
            'price' => 12800000,
            'mileage' => 42000,
        ])->assertUnauthorized();
    }

    public function test_authenticated_admin_can_update_price_and_mileage(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $vehicle = $this->createVehicle();

        $this->putJson("/api/vehicles/{$vehicle->id}", [
            'price' => 12800000,
            'mileage' => 42000,
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.mileage', 42000);

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'price' => 12800000,
            'mileage' => 42000,
        ]);
    }

    private function createVehicle(): Vehicle
    {
        return Vehicle::create([
            'title' => '2019 Toyota Premio',
            'brand' => 'Toyota',
            'model' => 'Premio',
            'manufacture_year' => 2019,
            'price' => 12000000,
            'mileage' => 45000,
            'fuel_type' => 'Petrol',
            'transmission' => 'Automatic',
            'location' => 'Colombo',
            'status' => 'Available',
        ]);
    }
}
