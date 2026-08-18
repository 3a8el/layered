<?php

namespace App\Policies;

use App\Models\Admin;

class AdminPolicy
{
    /**
     * An admin can't delete their own account (avoids locking themselves
     * out mid-session) or the last remaining admin account (avoids locking
     * everyone out of the panel entirely).
     */
    public function delete(Admin $admin, Admin $model): bool
    {
        if ($admin->is($model)) {
            return false;
        }

        return Admin::count() > 1;
    }
}
