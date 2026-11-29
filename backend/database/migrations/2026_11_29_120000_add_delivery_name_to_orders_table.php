<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /* The name typed at checkout, snapshotted on the order like the phone and
       address. With guest checkout, a returning email keeps its customer
       record's original name, so the order needs its own copy. */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_name')->nullable()->after('address_id');
        });

        // Existing orders: fill in from the customer record.
        DB::table('orders')
            ->whereNull('delivery_name')
            ->orderBy('id')
            ->each(function ($order) {
                $user = DB::table('users')->where('id', $order->user_id)->first(['first_name', 'last_name']);
                if ($user) {
                    DB::table('orders')->where('id', $order->id)->update([
                        'delivery_name' => trim("{$user->first_name} {$user->last_name}"),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('delivery_name');
        });
    }
};
