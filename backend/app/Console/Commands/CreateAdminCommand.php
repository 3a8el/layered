<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('admin:create {email} {--first-name=Admin} {--last-name=User}')]
#[Description('Create or update an admin panel account, prompting for a password')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        $email = $this->argument('email');

        $password = $this->secret('Password (min 8 characters)');
        $confirmation = $this->secret('Confirm password');

        if ($password !== $confirmation) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        if (strlen((string) $password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $admin = Admin::updateOrCreate(
            ['email' => $email],
            [
                'first_name' => $this->option('first-name'),
                'last_name' => $this->option('last-name'),
                'password' => $password,
            ]
        );

        $this->info("Admin ready: {$admin->email}");

        return self::SUCCESS;
    }
}
