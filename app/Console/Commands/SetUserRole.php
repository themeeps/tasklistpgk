<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Change a user's role from the terminal, e.g. to create the first superadmin:
 *   php artisan user:role ali superadmin
 */
class SetUserRole extends Command
{
    protected $signature = 'user:role {login : Email atau username} {role : superadmin, manager, supervisor, atau staff}';

    protected $description = 'Ubah role seorang user';

    public function handle(): int
    {
        $user = User::findByLogin($this->argument('login'));
        if (! $user) {
            $this->error('User tidak ditemukan.');

            return self::FAILURE;
        }

        $role = UserRole::tryFrom(strtolower($this->argument('role')));
        if (! $role) {
            $this->error('Role tidak dikenal. Pilih: '.implode(', ', array_column(UserRole::cases(), 'value')).'.');

            return self::FAILURE;
        }

        $user->role = $role;
        $user->save();

        $this->info("{$user->name} (@{$user->username}) sekarang {$role->label()}.");

        return self::SUCCESS;
    }
}
