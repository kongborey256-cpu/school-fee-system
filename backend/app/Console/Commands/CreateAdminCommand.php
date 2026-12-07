<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create {--name=} {--email=}';

    protected $description = 'Create the initial Admin account or promote an existing user with confirmation.';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Admin name');
        $email = $this->option('email') ?: $this->ask('Admin email');

        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            if (! $this->confirm("A user with {$email} already exists. Promote this user to Admin?", false)) {
                $this->error('Aborted. No changes were made.');

                return self::FAILURE;
            }

            $existing->role = Role::Admin;
            $existing->save();

            $this->info("Existing user {$email} promoted to Admin.");

            return self::SUCCESS;
        }

        $password = $this->secret('Admin password');
        $confirmation = $this->secret('Confirm admin password');

        if ($password === null || $password !== $confirmation) {
            $this->error('Passwords do not match. No account was created.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $user->role = Role::Admin;
        $user->save();

        $this->info("Admin account created for {$email}.");

        return self::SUCCESS;
    }
}
