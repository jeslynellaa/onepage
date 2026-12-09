<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A System Procedure draft has no revision number until it is approved, and the live
     * databases already allow that. The original create migration declared the column
     * NOT NULL, so a database built from migrations alone (e.g. the tests') refused drafts.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('revision_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('revision_number')->nullable(false)->change();
        });
    }
};
