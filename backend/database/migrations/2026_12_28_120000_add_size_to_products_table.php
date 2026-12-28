<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /* Which menu tab a product sits under: 'full' (The Full Table, large
       trays) or 'mini' (The Minis, small trays). Every existing product is a
       large tray. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('size')->default('full')->after('slug');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('size');
        });
    }
};
