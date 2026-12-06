<?php

namespace Modules\Admin\Console;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:user {email} {--name=Maintainer}';

    protected $description = 'Create an admin account, or reset its password. Every account is an admin.';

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
        $this->info("Admin account ready: {$user->email}. Sign in at /admin/login");

        return self::SUCCESS;
    }
}
