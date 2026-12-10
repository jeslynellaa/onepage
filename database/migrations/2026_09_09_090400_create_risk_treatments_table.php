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
        Schema::create('risk_treatments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('risk_id')->constrained()->cascadeOnDelete();
            $table->enum('option', ['avoid', 'reduce', 'transfer', 'accept', 'pursue']);
            $table->text('action');

            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('target_date')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->string('status')->default('Open');

            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->enum('effectiveness', ['Effective', 'Not Effective', 'Partially Effective'])->nullable();
            $table->text('verification_remarks')->nullable();

            $table->timestamps();

            $table->index(['responsible_id', 'target_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('risk_treatments');
    }
};
