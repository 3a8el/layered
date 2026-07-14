<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('admin:create {email} {--first-name=Admin} {--last-name=User}')]
#[Description('Create or promote a user to admin panel access, prompting for a password')]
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

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'first_name' => $this->option('first-name'),
                'last_name' => $this->option('last-name'),
                'password' => $password,
                'is_admin' => true,
            ]
        );

        $this->info("Admin ready: {$user->email}");

        return self::SUCCESS;
    }
}
