<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Profile photos are REFERENCED, never stored: we keep the image URL on its
 * original site and the page it was found on, and the browser loads it from there.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholars', function (Blueprint $table) {
            $table->string('photo_url', 2048)->nullable()->after('links');
            $table->string('photo_source', 2048)->nullable()->after('photo_url');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->string('photo_url', 2048)->nullable()->after('tie_basis');
        });
    }

    public function down(): void
    {
        Schema::table('scholars', fn (Blueprint $table) => $table->dropColumn(['photo_url', 'photo_source']));
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn('photo_url'));
    }
};
