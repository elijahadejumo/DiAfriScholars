<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per published scholar record. Mirrors the record model in the
 * build guide: every claim points to an entry in the `evidence` map.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholars', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();            // stable, never reused
            $table->string('status')->default('published')->index(); // published | withdrawn

            $table->string('name');
            $table->json('name_alternatives')->nullable();

            $table->string('orcid', 19)->nullable()->unique();
            $table->string('openalex')->nullable()->unique();
            $table->string('wikidata')->nullable();

            $table->string('track')->index();
            $table->string('rank')->nullable();          // as printed on the evidence page

            // Current primary affiliation (must be outside Africa).
            $table->string('organization');
            $table->string('organization_ror')->nullable();
            $table->char('country', 2)->index();
            $table->string('unit')->nullable();
            $table->json('current_evidence');            // evidence keys, e.g. ["e1"]

            // African tie.
            $table->json('tie_countries');               // ISO alpha-2 codes
            $table->json('tie_basis');
            $table->json('tie_evidence');

            $table->json('fields')->nullable();          // at most 5, curated
            $table->json('education')->nullable();
            $table->json('open_to')->nullable();         // set only by the scholar
            $table->json('links')->nullable();
            $table->json('evidence');                    // key => {url, supports, quote, retrieved}

            $table->unsignedInteger('works_count')->nullable(); // cached summary count only

            $table->date('last_verified');
            $table->string('verification_method');       // pipeline_and_human | contribution | self_claimed
            $table->string('reviewer')->nullable();
            $table->boolean('claimed_by_owner')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholars');
    }
};
