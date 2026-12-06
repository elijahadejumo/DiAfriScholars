<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Leads are PRIVATE: people worth checking, from OpenAlex, form submissions or
 * CSV uploads. Nothing here is public until a reviewer approves it, which
 * creates or updates a Scholar record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('source');                       // openalex | submission | csv
            $table->string('source_ref')->nullable();       // e.g. OpenAlex author ID
            $table->string('kind')->default('add');         // add | update | remove
            $table->foreignId('scholar_id')->nullable()->constrained('scholars')->nullOnDelete();
            $table->string('status')->default('new')->index(); // new | approved | rejected | deferred
            $table->integer('score')->default(0)->index();

            $table->string('name');
            $table->string('orcid', 19)->nullable()->index();
            $table->string('openalex')->nullable()->index();

            $table->json('current')->nullable();            // {organization, ror, country, unit, role}
            $table->json('african_ties')->nullable();       // [{institution, country, years, source}]
            $table->json('education')->nullable();          // from ORCID
            $table->json('employment')->nullable();         // from ORCID
            $table->json('fields')->nullable();
            $table->unsignedInteger('works_count')->nullable();
            $table->timestamp('enriched_at')->nullable();

            // Form and CSV submissions.
            $table->string('role_url', 2048)->nullable();
            $table->string('tie_url', 2048)->nullable();
            $table->string('tie_country', 2)->nullable();
            $table->string('tie_basis')->nullable();
            $table->boolean('is_self')->nullable();
            $table->text('notes')->nullable();
            $table->json('checks')->nullable();             // automatic page checks

            $table->json('raw')->nullable();
            $table->text('review_note')->nullable();
            $table->string('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'source_ref']);
        });

        Schema::create('suppressions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('organization')->nullable();
            $table->string('orcid', 19)->nullable()->index();
            $table->string('openalex')->nullable()->index();
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppressions');
        Schema::dropIfExists('leads');
    }
};
