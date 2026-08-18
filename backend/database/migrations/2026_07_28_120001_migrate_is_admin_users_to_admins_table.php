<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Admin accounts move out of `users` into their own `admins` table/guard
   (see App\Models\Admin) so admin logins are fully separate from customer
   accounts. Existing users flagged is_admin=true are carried over as-is
   (same email/password hash) before the flag column is dropped. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('is_admin', true)->orderBy('id')->each(function ($user) {
            DB::table('admins')->insertOrIgnore([
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'password' => $user->password,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('badge');
        });

        // Intentionally doesn't restore which users were previously admins
        // or remove their carried-over rows from `admins` -- this migration
        // isn't meant to be rolled back against a live dataset.
    }
};
