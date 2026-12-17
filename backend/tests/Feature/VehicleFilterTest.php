<?php

namespace Tests\Feature;

use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_vehicles_can_be_filtered_by_body_type(): void
    {
        Vehicle::factory()->create(['body_type' => 'SUV']);
        Vehicle::factory()->create(['body_type' => 'Sedan']);

        $this->getJson('/api/vehicles?body_type=SUV')->assertOk()->assertJsonPath('count', 1);
    }
}
