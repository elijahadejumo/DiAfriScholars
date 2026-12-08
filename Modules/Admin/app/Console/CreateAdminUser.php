<?php

namespace Modules\Admin\Console;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:user {email} {--name=Maintainer} {--super : Make this account a super admin}';

    protected $description = 'Create an admin account, or reset its password. Use --super to make it a super admin.';

    public function handle(): int
    {
        $password = $this->secret('Password (at least 12 characters)');
        $v = Validator::make(['email' => $this->argument('email'), 'password' => $password], [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12'],
        ]);
        if ($v->fails()) {
            $this->error($v->errors()->first());

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $this->argument('email')], ['name' => $this->option('name'), 'password' => $password]);
        $user->forceFill(['disabled_at' => null] + ($this->option('super') ? ['role' => User::ROLE_SUPER_ADMIN] : []))->save();
        $this->info("{$user->roleLabel()} account ready: {$user->email}. Sign in at /admin/login");

        return self::SUCCESS;
    }
}
