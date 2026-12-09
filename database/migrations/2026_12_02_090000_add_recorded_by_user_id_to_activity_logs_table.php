<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A document brought in from a client's previous system was already prepared, reviewed and
     * approved before it reached OnePage. Those steps are logged with their real (past) dates
     * under the people who did them, and this column names who entered them into OnePage, so
     * the trail never presents them as having happened in the app.
     */
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreignId('recorded_by_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recorded_by_user_id');
        });
    }
};
