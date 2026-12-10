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
        Schema::create('risks', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no');

            // "Effect (Risk: Threat or Opportunity)" on F-BPL-004 — each row is one or the
            // other, with a separate OPPORTUNITIES section at the bottom of the register.
            $table->enum('type', ['risk', 'opportunity'])->default('risk');

            // Area/Process on F-BPL-004 — sourced from the same Sections used for document
            // control (process_owner/reviewer/approver), not a free-text field.
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();

            // F-BPL-004's ECC columns: Effect (description), Causal Factor (cause), Context.
            $table->text('description');
            $table->text('cause')->nullable();
            $table->text('context')->nullable();

            $table->string('status')->default('Open');

            // No separate owner field — a risk's owner is whoever process-owns the section
            // it's raised against (Section::process_owner_id), never a value stored here.
            $table->foreignId('raised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('raised_at')->nullable();

            // The goal rating the process owner is aiming for once planned controls are in
            // place — a stated target, not a computed assessment (see docs/risk-module.md).
            $table->unsignedTinyInteger('target_likelihood')->nullable();
            $table->unsignedTinyInteger('target_consequence_rating')->nullable();
            $table->unsignedTinyInteger('target_rating')->nullable();
            $table->string('target_level')->nullable();

            // F-BPL-004's own "Remarks" column (e.g. "new risk", "transferred to new format") —
            // a note about the row itself, distinct from a treatment's verification remarks.
            $table->text('remarks')->nullable();

            $table->text('delete_justification')->nullable();

            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'reference_no']);
            $table->index(['company_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('risks');
    }
};
