<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scholar of the Month. One row per month, mirroring data/features/YYYY-MM.yaml.
 * A living scholar is featured only after approving the final text in writing;
 * a legacy feature cites its sources instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->char('month', 7)->unique();          // YYYY-MM
            $table->foreignId('scholar_id')->constrained('scholars')->cascadeOnDelete();
            $table->string('headline');
            $table->text('summary');
            $table->json('qa')->nullable();              // [{q, a}]
            $table->json('sources')->nullable();         // legacy features: [{title, url}]
            $table->string('theme')->nullable();         // e.g. "Africa Day", "Black History Month (UK)"
            $table->date('approved_at')->nullable();     // the scholar's written approval
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('features');
    }
};
