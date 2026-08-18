<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\User;

class UserPolicy
{
    /**
     * Customers with existing orders can't be deleted -- doing so would
     * cascade-delete their order history (see orders.user_id ->
     * cascadeOnDelete()) rather than just removing the account.
     */
    public function delete(Admin $admin, User $user): bool
    {
        return $user->orders()->doesntExist();
    }

    public function deleteAny(Admin $admin): bool
    {
        return true;
    }
}
