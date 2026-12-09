<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Account roles that are really QMS roles, mapped to their App\Enums\QmsRole value.
     * Written out here rather than read from the enum so this migration never changes meaning.
     */
    private const FROM_ACCOUNT_ROLE = [
        'Document Controller' => 'document_controller',
        'Top Management' => 'top_management',
    ];

    public function up(): void
    {
        Schema::create('user_qms_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->timestamps();

            $table->unique(['user_id', 'role']);
            $table->index('role');
        });

        // Copy only: users.role is left as it is, so everything that checks it keeps working.
        $now = now();

        DB::table('users')
            ->whereIn('role', array_keys(self::FROM_ACCOUNT_ROLE))
            ->orderBy('id')
            ->get(['id', 'role'])
            ->chunk(500)
            ->each(fn ($users) => DB::table('user_qms_roles')->insertOrIgnore(
                $users->map(fn ($user) => [
                    'user_id' => $user->id,
                    'role' => self::FROM_ACCOUNT_ROLE[$user->role],
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all()
            ));
    }

    public function down(): void
    {
        Schema::dropIfExists('user_qms_roles');
    }
};
