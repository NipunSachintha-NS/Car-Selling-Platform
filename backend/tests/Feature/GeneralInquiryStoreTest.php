<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeneralInquiryStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_general_inquiry_can_be_submitted_without_a_vehicle(): void
    {
        $this->postJson('/api/inquiries', [
            'customer_name' => 'Nipun Sachintha',
            'phone_number' => '0718650052',
            'email' => 'nipun@gmail.com',
            'message' => '[General Inquiry] Test',
        ])->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.vehicle_id', null);

        $this->assertDatabaseHas('vehicle_inquiries', [
            'vehicle_id' => null,
            'customer_name' => 'Nipun Sachintha',
            'phone_number' => '0718650052',
            'status' => 'New',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson('/api/inquiries')
            ->assertOk()
            ->assertJsonPath('data.0.customer_name', 'Nipun Sachintha')
            ->assertJsonPath('data.0.message', '[General Inquiry] Test')
            ->assertJsonPath('data.0.status', 'New')
            ->assertJsonPath('data.0.vehicle', null);
    }
}
