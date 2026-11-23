<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * expires_at was created as a bare NOT NULL timestamp and is the first
     * TIMESTAMP column in the table. On MariaDB / MySQL with
     * explicit_defaults_for_timestamp=OFF that silently becomes
     * "DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP", so any update to
     * the row (e.g. marking it sent) reset the expiry to "now" and the emailed
     * link arrived already expired. Re-declaring it with an explicit default
     * and no ON UPDATE clause removes the auto-update.
     */
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->timestamp('expires_at')->useCurrent()->change();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->timestamp('expires_at')->change();
        });
    }
};
