<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'app:admin {email} {--name=Administrator}';

    protected $description = 'Create an administrator, or promote an existing user to administrator';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $password = (string) $this->secret('Password (at least 8 characters, letters and numbers)');
            $check = Validator::make(compact('email', 'password'), [
                'email' => ['required', 'email'],
                'password' => ['required', Password::min(8)->letters()->numbers()],
            ]);
            if ($check->fails()) {
                $this->error($check->errors()->first());

                return self::FAILURE;
            }
            $user->fill(['name' => $this->option('name'), 'password' => $password]);
        }

        $user->role = Role::Admin;
        $user->save();
        $this->info("{$email} is now an administrator.");

        return self::SUCCESS;
    }
}
