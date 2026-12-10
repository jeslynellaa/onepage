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
        Schema::create('risk_soar', function (Blueprint $table) {
            $table->foreignId('risk_id')->constrained()->cascadeOnDelete();
            $table->foreignId('soar_entry_id')->constrained('soar_entries')->cascadeOnDelete();

            $table->timestamps();

            $table->primary(['risk_id', 'soar_entry_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('risk_soar');
    }
};
