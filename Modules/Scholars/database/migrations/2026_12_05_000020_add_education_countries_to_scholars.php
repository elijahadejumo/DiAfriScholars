<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Countries where the scholar studied, kept alongside `education` so the
 * directory can filter by "Studied in" (e.g. a bachelor's in Nigeria).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholars', function (Blueprint $table) {
            $table->json('education_countries')->nullable()->after('education');
        });

        foreach (DB::table('scholars')->get(['id', 'education']) as $row) {
            $countries = collect(json_decode($row->education ?? '[]', true))->pluck('country')->filter()->map(fn ($c) => strtoupper($c))->unique()->values();
            DB::table('scholars')->where('id', $row->id)->update(['education_countries' => $countries->toJson()]);
        }
    }

    public function down(): void
    {
        Schema::table('scholars', fn (Blueprint $table) => $table->dropColumn('education_countries'));
    }
};
