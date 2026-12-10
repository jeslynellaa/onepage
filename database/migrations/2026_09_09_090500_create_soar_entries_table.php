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
        Schema::create('soar_entries', function (Blueprint $table) {
            $table->id();

            $table->enum('quadrant', ['strength', 'opportunity', 'aspiration', 'result']);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('period')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            $table->timestamps();

            $table->index(['company_id', 'quadrant']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('soar_entries');
    }
};
