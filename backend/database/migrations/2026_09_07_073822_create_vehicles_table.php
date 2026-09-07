<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('brand');
            $table->string('model');
            $table->integer('manufacture_year');
            $table->decimal('price', 14, 2);
            $table->integer('mileage');
            $table->string('fuel_type');
            $table->string('transmission');
            $table->integer('engine_capacity_cc')->nullable();
            $table->string('body_type')->nullable();
            $table->string('location')->default('Colombo');
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->string('primary_image_url')->nullable();
            $table->json('gallery_images')->nullable();
            $table->string('status')->default('Available'); // Available, Reserved, Sold
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
