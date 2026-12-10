<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Create an account from the terminal. There is no public sign-up page, so this
 * is how the first superadmin is made on a fresh install:
 *   php artisan user:create
 * Missing options are asked for interactively.
 */
class CreateUser extends Command
{
    protected $signature = 'user:create
        {--name= : Nama lengkap}
        {--username= : Username}
        {--email= : Email}
        {--role=superadmin : superadmin, manager, supervisor, atau staff}
        {--password= : Password (kosongkan untuk diketik tersembunyi)}';

    protected $description = 'Buat user baru (misalnya superadmin pertama)';

    public function handle(): int
    {
        $data = [
            'name' => $this->option('name') ?? $this->ask('Nama lengkap'),
            'username' => mb_strtolower(trim((string) ($this->option('username') ?? $this->ask('Username')))),
            'email' => $this->option('email') ?? $this->ask('Email'),
            'role' => strtolower((string) $this->option('role')),
            'password' => $this->option('password') ?? $this->secret('Password (min. 8 karakter)'),
        ];

        $validator = Validator::make($data, StoreUserRequest::accountRules() + [
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', Password::min(8)],
        ], StoreUserRequest::accountMessages());

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($data);
        $user->role = UserRole::from($data['role']);
        $user->save();

        $this->info("User {$user->name} (@{$user->username}) dibuat sebagai {$user->role->label()}.");

        return self::SUCCESS;
    }
}
