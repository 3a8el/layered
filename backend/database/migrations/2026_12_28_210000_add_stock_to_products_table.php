<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Null = not counted: orders are unlimited, as before.
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('stock')->nullable()->after('is_few_left');
        });

        // How many this line took from the stock, so a cancelled order gives
        // back exactly that (0 for orders placed while nothing was counted).
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('stock_taken')->default(0)->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('stock');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('stock_taken');
        });
    }
};
