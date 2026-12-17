<?php

namespace App\Services;

use App\Models\Order;

/**
 * PayHere hosted card checkout (Visa, Mastercard, Amex).
 *
 * The buyer's browser posts a signed form to PayHere, and PayHere then calls our notify_url
 * server-to-server with a signed result. Only that verified notification can mark an order paid;
 * the browser coming back to the site proves nothing. Card details never reach this server.
 */
class PayHere
{
    public const STATUS_SUCCESS = '2';

    public const STATUS_CANCELLED = '-1';

    public const STATUS_FAILED = '-2';

    public const STATUS_CHARGED_BACK = '-3';

    /** Local test checkout with no PayHere account. Never in production: it would give cars away. */
    public function fake(): bool
    {
        return (bool) config('services.payhere.fake') && ! app()->isProduction();
    }

    public function enabled(): bool
    {
        if ($this->fake()) {
            return true;
        }

        // PayHere's sandbox accepts public test cards, so it must not sell real cars.
        if (config('services.payhere.sandbox') && app()->isProduction()) {
            return false;
        }

        return filled(config('services.payhere.merchant_id'))
            && filled(config('services.payhere.merchant_secret'));
    }

    public function checkoutUrl(Order $order): string
    {
        if ($this->fake()) {
            return $this->frontendUrl('/checkout/test/'.$order->order_id);
        }

        return config('services.payhere.sandbox')
            ? 'https://sandbox.payhere.lk/pay/checkout'
            : 'https://www.payhere.lk/pay/checkout';
    }

    /**
     * @return array<string, string>
     */
    public function checkoutFields(Order $order): array
    {
        [$first, $last] = array_pad(explode(' ', trim($order->customer_name), 2), 2, '-');

        return [
            'merchant_id' => $this->merchantId(),
            'return_url' => $this->frontendUrl('/checkout/result/'.$order->order_id),
            'cancel_url' => $this->frontendUrl('/checkout/result/'.$order->order_id.'?cancelled=1'),
            'notify_url' => route('payhere.notify'),
            'order_id' => $order->order_id,
            'items' => $order->vehicle_title,
            'currency' => $order->currency,
            'amount' => $order->amount,
            'first_name' => $first,
            'last_name' => $last,
            'email' => $order->email,
            'phone' => $order->phone,
            'address' => $order->address,
            'city' => $order->city,
            'country' => 'Sri Lanka',
            'hash' => strtoupper(md5($this->merchantId().$order->order_id.$order->amount.$order->currency.$this->secretHash())),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function verifyNotification(array $data): bool
    {
        return $this->enabled()
            && hash_equals($this->merchantId(), (string) ($data['merchant_id'] ?? ''))
            && hash_equals($this->notificationSignature($data), strtoupper((string) ($data['md5sig'] ?? '')));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function notificationSignature(array $data): string
    {
        return strtoupper(md5(
            ($data['merchant_id'] ?? '').($data['order_id'] ?? '').($data['payhere_amount'] ?? '')
            .($data['payhere_currency'] ?? '').($data['status_code'] ?? '').$this->secretHash()
        ));
    }

    public function merchantId(): string
    {
        return $this->fake() ? 'FAKE-MERCHANT' : (string) config('services.payhere.merchant_id');
    }

    private function secretHash(): string
    {
        return strtoupper(md5($this->fake() ? 'fake-secret' : (string) config('services.payhere.merchant_secret')));
    }

    private function frontendUrl(string $path): string
    {
        return rtrim((string) config('app.frontend_url'), '/').$path;
    }
}
