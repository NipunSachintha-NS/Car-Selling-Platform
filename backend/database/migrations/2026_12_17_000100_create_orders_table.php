<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 40)->unique();
            // Kept when the vehicle is deleted: payment records must survive.
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('vehicle_title');
            $table->string('customer_name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('address');
            $table->string('city', 100);
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('LKR');
            $table->string('status', 20)->default('pending')->index();
            $table->string('payment_id')->nullable();
            $table->json('gateway_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
