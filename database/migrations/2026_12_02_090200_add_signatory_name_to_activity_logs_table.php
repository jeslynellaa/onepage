<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A document brought over from a client's previous system may have been prepared, reviewed
     * or approved by someone who left before the move and never had a OnePage account. Their
     * name and position are kept on the step's log row instead (see App\Support\ExistingDocuments).
     */
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('signatory_name')->nullable()->after('recorded_by_user_id');
            $table->string('signatory_position')->nullable()->after('signatory_name');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropColumn(['signatory_name', 'signatory_position']);
        });
    }
};
