<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin roles, disabled accounts and an activity log.
 *
 * The oldest existing account becomes the first super admin, so the site
 * owner keeps control after the upgrade. Any other existing account stays a
 * regular admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin')->after('email');
            $table->timestamp('disabled_at')->nullable()->after('role');
            $table->timestamp('last_login_at')->nullable()->after('disabled_at');
        });

        if ($first = DB::table('users')->orderBy('id')->value('id')) {
            DB::table('users')->where('id', $first)->update(['role' => 'super_admin']);
        }

        Schema::create('admin_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('user_name');               // kept if the account is later deleted
            $table->string('action');                  // route name, e.g. admin.scholars.update
            $table->string('summary', 500);
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activities');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'disabled_at', 'last_login_at']);
        });
    }
};
