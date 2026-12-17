<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Vehicle;
use App\Services\PayHere;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    // GET /api/orders (Staff)
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => Order::latest('id')->get(),
        ]);
    }

    // POST /api/orders (Start a card payment for a vehicle; buyer must be signed in)
    public function store(Request $request, PayHere $payhere): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|integer|exists:vehicles,id',
            'customer_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{9,}$/'],
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
        ]);

        if (! $payhere->enabled()) {
            return $this->error('Card payments are not available right now. Please contact the showroom.', 503);
        }

        return DB::transaction(function () use ($request, $validated, $payhere): JsonResponse {
            $vehicle = Vehicle::lockForUpdate()->findOrFail($validated['vehicle_id']);

            if ($vehicle->status !== 'Available') {
                return $this->error('This vehicle is no longer available.', 409);
            }

            $unpaid = Order::where('vehicle_id', $vehicle->id)->where('status', Order::STATUS_PENDING);

            // The same buyer starting again replaces their own unpaid order.
            (clone $unpaid)
                ->where('user_id', $request->user()->id)
                ->update(['status' => Order::STATUS_CANCELLED]);

            if ((clone $unpaid)->where('created_at', '>', now()->subMinutes(Order::HOLD_MINUTES))->exists()) {
                return $this->error('Another buyer is paying for this vehicle right now. Please try again in '.Order::HOLD_MINUTES.' minutes.', 409);
            }

            // The price always comes from our own record, never from the browser.
            $order = Order::create([
                ...$validated,
                'order_id' => Order::newOrderId(),
                'user_id' => $request->user()->id,
                'vehicle_title' => $vehicle->title,
                'amount' => $vehicle->price,
                'currency' => 'LKR',
                'status' => Order::STATUS_PENDING,
            ]);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'order_id' => $order->order_id,
                    'test_mode' => $payhere->fake(),
                    'action' => $payhere->checkoutUrl($order),
                    'fields' => $payhere->checkoutFields($order),
                ],
            ], 201);
        });
    }

    // GET /api/orders/{orderId} (Buyer's status page; no contact details)
    public function show(string $orderId, PayHere $payhere): JsonResponse
    {
        $order = Order::where('order_id', $orderId)->firstOrFail();

        return response()->json([
            'status' => 'success',
            'data' => [
                ...$order->only(['order_id', 'vehicle_id', 'vehicle_title', 'amount', 'currency', 'status', 'paid_at']),
                'test_mode' => $payhere->fake(),
            ],
        ]);
    }

    private function error(string $message, int $code): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message], $code);
    }
}
