<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Sold out" moved from a per-product flag to one kitchen-wide setting
 * (the kitchen is either fully booked until a date, or it isn't).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_out_of_stock', 'available_from']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_out_of_stock')->default(false)->after('is_active');
            $table->date('available_from')->nullable()->after('is_out_of_stock');
        });

        Schema::dropIfExists('settings');
    }
};
