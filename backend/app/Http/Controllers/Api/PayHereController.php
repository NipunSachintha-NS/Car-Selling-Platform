<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Vehicle;
use App\Services\PayHere;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class PayHereController extends Controller
{
    private const TEST_OUTCOMES = [
        'success' => PayHere::STATUS_SUCCESS,
        'failed' => PayHere::STATUS_FAILED,
        'cancel' => PayHere::STATUS_CANCELLED,
    ];

    /**
     * Server-to-server notification from PayHere: the only place an order becomes paid.
     */
    public function notify(Request $request, PayHere $payhere): Response
    {
        $data = $request->only([
            'merchant_id', 'order_id', 'payment_id', 'payhere_amount', 'payhere_currency',
            'status_code', 'md5sig', 'method', 'status_message',
        ]);

        if (! $payhere->verifyNotification($data)) {
            Log::warning('PayHere notify: invalid signature', ['order_id' => $data['order_id'] ?? null]);

            return response('invalid', 400);
        }

        return $this->record($data);
    }

    /**
     * Local test checkout only: signs the same notification PayHere would send and runs it through notify().
     */
    public function completeTest(Request $request, PayHere $payhere): JsonResponse
    {
        abort_unless($payhere->fake(), 404);

        $validated = $request->validate([
            'order_id' => 'required|string|max:40',
            'outcome' => ['required', Rule::in(array_keys(self::TEST_OUTCOMES))],
        ]);

        $order = Order::where('order_id', $validated['order_id'])
            ->where('status', Order::STATUS_PENDING)
            ->firstOrFail();

        $notice = [
            'merchant_id' => $payhere->merchantId(),
            'order_id' => $order->order_id,
            'payment_id' => 'TEST-'.random_int(100000, 999999),
            'payhere_amount' => $order->amount,
            'payhere_currency' => $order->currency,
            'status_code' => self::TEST_OUTCOMES[$validated['outcome']],
            'method' => 'TEST',
        ];
        $notice['md5sig'] = $payhere->notificationSignature($notice);

        $this->notify(Request::create(route('payhere.notify'), 'POST', $notice), $payhere);

        return response()->json(['status' => 'success', 'data' => ['status' => $order->refresh()->status]]);
    }

    /**
     * @param  array<string, mixed>  $data  A notification whose signature has been verified.
     */
    private function record(array $data): Response
    {
        return DB::transaction(function () use ($data): Response {
            $order = Order::where('order_id', $data['order_id'])->lockForUpdate()->first();

            if (! $order) {
                return response('unknown order', 404);
            }

            if ($data['payhere_currency'] !== $order->currency || $data['payhere_amount'] !== $order->amount) {
                Log::warning('PayHere notify: amount mismatch', ['order_id' => $order->order_id]);

                return response('amount mismatch', 400);
            }

            $unpaid = in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_FAILED, Order::STATUS_CANCELLED], true);

            $status = match ((string) $data['status_code']) {
                // A repeated notification must not sell the car twice or undo a later status.
                PayHere::STATUS_SUCCESS => $unpaid ? $this->sellVehicle($order) : $order->status,
                PayHere::STATUS_CHARGED_BACK => Order::STATUS_CHARGED_BACK,
                // A late "failed" can never overwrite "paid".
                PayHere::STATUS_FAILED => $unpaid ? Order::STATUS_FAILED : $order->status,
                PayHere::STATUS_CANCELLED => $unpaid ? Order::STATUS_CANCELLED : $order->status,
                default => $order->status,
            };

            if ($unpaid && $data['status_code'] === PayHere::STATUS_SUCCESS) {
                $order->paid_at = now();
                $order->payment_id = $data['payment_id'] ?? null;
            }

            $order->fill(['status' => $status, 'gateway_payload' => $data])->save();

            return response('ok');
        });
    }

    private function sellVehicle(Order $order): string
    {
        $sold = Vehicle::whereKey($order->vehicle_id)->where('status', '!=', 'Sold')->update(['status' => 'Sold']);

        if (! $sold) {
            Log::critical('Payment received for a vehicle that is already sold: refund needed', ['order_id' => $order->order_id]);

            return Order::STATUS_REFUND_DUE;
        }

        return Order::STATUS_PAID;
    }
}
