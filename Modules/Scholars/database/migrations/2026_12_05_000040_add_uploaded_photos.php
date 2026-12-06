<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional uploaded photos. A submission's upload stays PRIVATE (leads.photo_upload)
 * until a maintainer approves it; it then moves to public storage (scholars.photo_path).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholars', fn (Blueprint $table) => $table->string('photo_path')->nullable()->after('photo_source'));
        Schema::table('leads', fn (Blueprint $table) => $table->string('photo_upload')->nullable()->after('photo_url'));
    }

    public function down(): void
    {
        Schema::table('scholars', fn (Blueprint $table) => $table->dropColumn('photo_path'));
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn('photo_upload'));
    }
};
