<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();

            // Snapshotted at order time — a saved address can change later,
            // but the order should always show what was true when it was placed.
            $table->string('delivery_full_address');
            $table->string('delivery_phone');
            $table->string('delivery_email')->nullable();

            $table->date('delivery_date');
            $table->string('delivery_time_slot');

            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('shipping_fee');
            $table->unsignedInteger('total');

            $table->string('payment_method')->default('instapay');
            $table->enum('status', ['preparing', 'delivered', 'cancelled'])->default('preparing');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
