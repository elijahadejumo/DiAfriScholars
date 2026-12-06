<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Scholars\Support\Disciplines;

/**
 * Broad disciplines (Economics, Political Science, Arts...) derived from each
 * record's fields, for browsing and filtering. Also re-joins OpenAlex field
 * names that an earlier comma split broke apart.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['scholars', 'leads'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, fn (Blueprint $t) => $t->json('disciplines')->nullable()->after('fields'));

            foreach (DB::table($table)->get(['id', 'fields']) as $row) {
                $fields = Disciplines::splitFields(implode(', ', json_decode($row->fields ?? '[]', true) ?: []));
                DB::table($table)->where('id', $row->id)->update([
                    'fields' => json_encode($fields),
                    'disciplines' => json_encode(Disciplines::fromFields($fields)),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['scholars', 'leads'] as $table) {
            if (Schema::hasColumn($table, 'disciplines')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('disciplines'));
            }
        }
    }
};
