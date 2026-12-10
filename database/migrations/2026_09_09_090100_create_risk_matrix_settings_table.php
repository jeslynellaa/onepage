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
        Schema::create('risk_matrix_settings', function (Blueprint $table) {
            $table->id();
            $table->json('likelihood_labels');
            $table->json('severity_labels');
            $table->json('band_thresholds');

            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            $table->timestamps();

            $table->unique('company_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('risk_matrix_settings');
    }
};
