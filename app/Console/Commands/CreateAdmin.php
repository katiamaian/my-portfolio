<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email? : Email for the admin account}';

    protected $description = 'Create an admin account or promote an existing user';

    public function handle(): int
    {
        $email = trim((string) ($this->argument('email') ?? $this->ask('Admin email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        if ($user) {
            if ($user->isAdmin()) {
                $this->info("{$email} already has admin access.");

                return self::SUCCESS;
            }

            $user->forceFill(['role' => 'admin'])->save();
            $this->info("Admin access granted to the existing account {$email}.");

            return self::SUCCESS;
        }

        $name = trim((string) $this->ask('Admin name'));
        if ($name === '') {
            $this->error('Admin name is required.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (minimum 8 characters)');
        $confirmation = $this->secret('Confirm password');
        if (! \is_string($password) || \strlen($password) < 8 || $password !== $confirmation) {
            $this->error('The password must be at least 8 characters and both entries must match.');

            return self::FAILURE;
        }

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
        $user->forceFill(['role' => 'admin'])->save();

        $this->info("Admin account {$email} created in the configured application database.");

        return self::SUCCESS;
    }
}
