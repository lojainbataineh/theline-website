<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Creates or updates a shop team account for the live orders screen. The password is typed at the prompt and never
 * stored anywhere but the database (hashed).
 */
#[Signature('shop:staff {email : The team member\'s email} {--name= : Name shown in the order history} {--role=staff : owner (everything) or staff (orders and the live screen)}')]
#[Description('Create or update a shop team account for the web admin, the live orders screen and the app')]
class MakeStaff extends Command
{
    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $name = (string) ($this->option('name') ?: $this->ask('Name', 'The Line team'));
        $role = UserRole::tryFrom((string) $this->option('role'));
        $password = (string) $this->secret('Password (at least 10 characters)');

        if ($role === null) {
            $this->error('The role must be owner or staff.');

            return self::FAILURE;
        }

        $validator = Validator::make(compact('email', 'name', 'password'), [
            'email' => ['required', 'email'],
            'name' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'min:10'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password, 'role' => $role]);
        $this->info("Team account ready: {$user->email} ({$role->value})");

        return self::SUCCESS;
    }
}
