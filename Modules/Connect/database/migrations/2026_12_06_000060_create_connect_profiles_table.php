<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a listed researcher says they are open to. Only the researcher sets
 * this, after signing in with ORCID. Kept apart from the scholar record so it
 * never touches directory curation; scholars.open_to is a public copy of it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connect_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholar_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('orcid', 19)->index();
            $table->json('open_to');
            $table->string('note', 280)->nullable();
            $table->string('contact_url', 2048)->nullable();
            $table->boolean('paused')->default(false);
            $table->timestamp('renewed_at');
            $table->timestamp('expires_at')->index();
            $table->timestamp('hidden_at')->nullable();   // set by a maintainer on misuse
            $table->string('hidden_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connect_profiles');
    }
};
