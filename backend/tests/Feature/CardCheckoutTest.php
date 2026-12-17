<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PayHere;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CardCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.frontend_url' => 'https://shop.test',
            'services.payhere' => ['merchant_id' => '1211149', 'merchant_secret' => 'secret', 'sandbox' => true, 'fake' => false],
        ]);

        Sanctum::actingAs($this->customer = User::factory()->create());
    }

    public function test_checkout_charges_the_stored_price_and_signs_the_order(): void
    {
        $vehicle = Vehicle::factory()->create(['price' => 12800000]);

        $response = $this->postJson('/api/orders', [...$this->buyer($vehicle), 'amount' => 1, 'price' => 1])
            ->assertCreated()
            ->assertJsonPath('data.action', 'https://sandbox.payhere.lk/pay/checkout')
            ->assertJsonPath('data.fields.amount', '12800000.00')
            ->assertJsonPath('data.fields.currency', 'LKR');

        $orderId = $response->json('data.order_id');
        $this->assertSame(
            strtoupper(md5('1211149'.$orderId.'12800000.00LKR'.strtoupper(md5('secret')))),
            $response->json('data.fields.hash'),
        );
        $this->assertStringNotContainsString('"secret"', $response->getContent());
        $this->assertSame('Available', $vehicle->refresh()->status);
        $this->assertSame($this->customer->id, Order::sole()->user_id);
    }

    public function test_guest_cannot_start_a_checkout(): void
    {
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/orders', $this->buyer(Vehicle::factory()->create()))->assertUnauthorized();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_requires_buyer_details(): void
    {
        $this->postJson('/api/orders', ['phone' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle_id', 'customer_name', 'email', 'phone', 'address', 'city']);
    }

    public function test_sold_vehicle_cannot_be_bought(): void
    {
        $vehicle = Vehicle::factory()->create(['status' => 'Sold']);

        $this->postJson('/api/orders', $this->buyer($vehicle))->assertConflict();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_unpaid_order_holds_the_vehicle_from_other_buyers_for_a_limited_time(): void
    {
        $vehicle = Vehicle::factory()->create();
        $other = User::factory()->create();

        $this->postJson('/api/orders', $this->buyer($vehicle))->assertCreated();
        Sanctum::actingAs($other);
        $this->postJson('/api/orders', $this->buyer($vehicle))->assertConflict();
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/orders', $this->buyer($vehicle))->assertCreated();

        $this->travel(Order::HOLD_MINUTES + 1)->minutes();
        Sanctum::actingAs($other);
        $this->postJson('/api/orders', $this->buyer($vehicle))->assertCreated();
    }

    public function test_checkout_is_off_without_credentials_and_in_production_test_modes(): void
    {
        $vehicle = Vehicle::factory()->create();

        config(['services.payhere.merchant_secret' => null]);
        $this->postJson('/api/orders', $this->buyer($vehicle))->assertServiceUnavailable();

        config(['services.payhere.merchant_secret' => 'secret', 'services.payhere.fake' => true]);
        $this->app->detectEnvironment(fn () => 'production');
        $this->postJson('/api/orders', $this->buyer($vehicle))->assertServiceUnavailable();
    }

    public function test_verified_payment_marks_the_order_paid_and_the_vehicle_sold(): void
    {
        $order = Order::factory()->create();

        $this->notify($order, PayHere::STATUS_SUCCESS)->assertOk();

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame('320025', $order->payment_id);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('Sold', $order->vehicle->status);

        // Repeats and late failures change nothing.
        $this->notify($order, PayHere::STATUS_SUCCESS)->assertOk();
        $this->notify($order, PayHere::STATUS_FAILED)->assertOk();
        $this->assertSame(Order::STATUS_PAID, $order->refresh()->status);
    }

    /**
     * @param  array<string, string>  $tampered
     */
    #[DataProvider('tamperedNotifications')]
    public function test_tampered_notification_is_rejected(array $tampered, bool $resign): void
    {
        $order = Order::factory()->create();

        $this->notify($order, PayHere::STATUS_SUCCESS, $tampered, $resign)->assertBadRequest();

        $this->assertSame(Order::STATUS_PENDING, $order->refresh()->status);
        $this->assertSame('Available', $order->vehicle->status);
    }

    /**
     * @return array<string, array{array<string, string>, bool}>
     */
    public static function tamperedNotifications(): array
    {
        return [
            'forged signature' => [['md5sig' => 'FORGED'], false],
            'other merchant' => [['merchant_id' => '999'], true],
            'lower amount' => [['payhere_amount' => '1.00'], true],
            'other currency' => [['payhere_currency' => 'USD'], true],
        ];
    }

    #[DataProvider('unpaidOutcomes')]
    public function test_unsuccessful_payment_leaves_the_vehicle_for_sale(string $code, string $status): void
    {
        $order = Order::factory()->create();

        $this->notify($order, $code)->assertOk();

        $this->assertSame($status, $order->refresh()->status);
        $this->assertSame('Available', $order->vehicle->status);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unpaidOutcomes(): array
    {
        return [
            'failed' => [PayHere::STATUS_FAILED, Order::STATUS_FAILED],
            'cancelled' => [PayHere::STATUS_CANCELLED, Order::STATUS_CANCELLED],
            'pending' => ['0', Order::STATUS_PENDING],
        ];
    }

    public function test_second_payment_for_the_same_vehicle_is_flagged_for_refund(): void
    {
        $first = Order::factory()->create();
        $second = Order::factory()->create(['vehicle_id' => $first->vehicle_id]);

        $this->notify($first, PayHere::STATUS_SUCCESS)->assertOk();
        $this->notify($second, PayHere::STATUS_SUCCESS)->assertOk();

        $this->assertSame(Order::STATUS_PAID, $first->refresh()->status);
        $this->assertSame(Order::STATUS_REFUND_DUE, $second->refresh()->status);
    }

    public function test_chargeback_is_recorded(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_PAID]);

        $this->notify($order, PayHere::STATUS_CHARGED_BACK)->assertOk();

        $this->assertSame(Order::STATUS_CHARGED_BACK, $order->refresh()->status);
    }

    public function test_status_page_data_hides_contact_details(): void
    {
        $order = Order::factory()->create();

        $this->getJson('/api/orders/'.$order->order_id)
            ->assertOk()
            ->assertJsonPath('data.status', Order::STATUS_PENDING)
            ->assertJsonMissingPath('data.email')
            ->assertJsonMissingPath('data.phone');
        $this->getJson('/api/orders/AM-UNKNOWN')->assertNotFound();
    }

    public function test_only_staff_can_list_orders(): void
    {
        $order = Order::factory()->create();

        $this->getJson('/api/orders')->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'staff']));
        $this->getJson('/api/orders')->assertOk()->assertJsonPath('data.0.order_id', $order->order_id);
    }

    public function test_local_test_checkout_completes_an_order_only_when_switched_on(): void
    {
        $order = Order::factory()->create();
        $body = ['order_id' => $order->order_id, 'outcome' => 'success'];

        $this->postJson('/api/payhere/test/complete', $body)->assertNotFound();
        $this->assertSame(Order::STATUS_PENDING, $order->refresh()->status);

        config(['services.payhere.fake' => true]);
        $this->postJson('/api/payhere/test/complete', $body)->assertOk()->assertJsonPath('data.status', Order::STATUS_PAID);
        $this->assertSame('Sold', $order->vehicle->refresh()->status);
    }

    /**
     * @return array<string, mixed>
     */
    private function buyer(Vehicle $vehicle): array
    {
        return [
            'vehicle_id' => $vehicle->id,
            'customer_name' => 'Kasun Fernando',
            'email' => 'kasun@example.com',
            'phone' => '077 123 4567',
            'address' => '1 Galle Road',
            'city' => 'Colombo',
        ];
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function notify(Order $order, string $code, array $overrides = [], bool $sign = true): TestResponse
    {
        $notice = [
            'merchant_id' => '1211149',
            'order_id' => $order->order_id,
            'payment_id' => '320025',
            'payhere_amount' => $order->amount,
            'payhere_currency' => 'LKR',
            'status_code' => $code,
            ...$overrides,
        ];

        if ($sign) {
            $notice['md5sig'] = app(PayHere::class)->notificationSignature($notice);
        }

        return $this->post('/api/payhere/notify', $notice);
    }
}
