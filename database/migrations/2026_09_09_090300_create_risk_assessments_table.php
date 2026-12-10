<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('risk_id')->constrained()->cascadeOnDelete();
            $table->enum('stage', ['inherent', 'residual']);

            $table->unsignedTinyInteger('likelihood');

            // Per SD-BPL-01's consequence evaluation guideline: each impact category is
            // rated NE (null), 1 (Low), 3 (Moderate), or 5 (High) — never a continuous 1-5
            // scale. The overall Consequence Rating used in the formula is the highest of
            // whichever categories apply, stored in consequence_rating below.
            $table->unsignedTinyInteger('people')->nullable();
            $table->unsignedTinyInteger('process')->nullable();
            $table->unsignedTinyInteger('profitability')->nullable();
            $table->unsignedTinyInteger('customer')->nullable();
            $table->unsignedTinyInteger('external_provider')->nullable();
            $table->unsignedTinyInteger('regulators')->nullable();
            $table->unsignedTinyInteger('other_stakeholders')->nullable();

            $table->unsignedTinyInteger('consequence_rating');
            $table->unsignedTinyInteger('rating');
            $table->string('level');

            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->useCurrent();
            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->index(['risk_id', 'stage']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('risk_assessments');
    }
};
