<?php

namespace Tests\Feature;

use App\Enums\QmsRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserQmsRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_hold_several_qms_roles_alongside_their_access_level_and_job_title(): void
    {
        $user = User::factory()->create(['role' => 'Admin', 'position' => 'Business Solutions Specialist']);
        $user->qmsRoles()->create(['role' => QmsRole::Qmr]);
        $user->qmsRoles()->create(['role' => QmsRole::LeadAuditor]);

        $user = $user->fresh();
        $this->assertTrue($user->hasQmsRole(QmsRole::Qmr));
        $this->assertTrue($user->hasQmsRole(QmsRole::LeadAuditor));
        $this->assertFalse($user->hasQmsRole(QmsRole::DocumentController));
        $this->assertSame('Admin', $user->role);
        $this->assertSame('Business Solutions Specialist', $user->position);
    }

    public function test_the_same_qms_role_cannot_be_given_twice(): void
    {
        $user = User::factory()->create();
        $user->qmsRoles()->create(['role' => QmsRole::Qmr]);

        $this->expectException(QueryException::class);
        $user->qmsRoles()->create(['role' => QmsRole::Qmr]);
    }

    public function test_users_can_be_filtered_by_qms_role(): void
    {
        $company = Company::factory()->create();
        $auditor = User::factory()->create(['company_id' => $company->id]);
        $auditor->qmsRoles()->create(['role' => QmsRole::LeadAuditor]);
        User::factory()->create(['company_id' => $company->id]);

        $found = User::where('company_id', $company->id)->withQmsRole(QmsRole::LeadAuditor)->pluck('id');

        $this->assertEquals([$auditor->id], $found->all());
    }

    public function test_migration_copies_qms_roles_out_of_the_account_role_without_changing_it(): void
    {
        $migration = 'database/migrations/2026_11_23_100000_create_user_qms_roles_table.php';
        Artisan::call('migrate:rollback', ['--path' => $migration]);

        $controller = User::factory()->create(['role' => 'Document Controller']);
        $manager = User::factory()->create(['role' => 'Top Management']);
        $reviewer = User::factory()->create(['role' => 'Reviewer']);
        $plain = User::factory()->create(['role' => 'User']);

        Artisan::call('migrate', ['--path' => $migration]);

        $this->assertTrue($controller->fresh()->hasQmsRole(QmsRole::DocumentController));
        $this->assertTrue($manager->fresh()->hasQmsRole(QmsRole::TopManagement));
        $this->assertCount(0, $reviewer->fresh()->qmsRoles);
        $this->assertCount(0, $plain->fresh()->qmsRoles);
        $this->assertSame(2, DB::table('user_qms_roles')->count());

        // The account role is untouched, so existing permission checks still work.
        $this->assertSame('Document Controller', $controller->fresh()->role);
        $this->assertSame('Top Management', $manager->fresh()->role);
    }
}
