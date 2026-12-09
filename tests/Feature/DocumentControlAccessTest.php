<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Document;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Who may change profiles, section roles and procedures, and that signatures stay with
 * the people who actually signed.
 */
class DocumentControlAccessTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $reviewer;

    private User $approver;

    private User $controller;

    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $this->company->id]);
        $this->reviewer = User::factory()->create(['company_id' => $this->company->id]);
        $this->approver = User::factory()->create(['company_id' => $this->company->id]);
        $this->controller = User::factory()->role('Document Controller')->create(['company_id' => $this->company->id]);

        $this->section = Section::factory()->create([
            'company_id' => $this->company->id,
            'process_owner_id' => $this->owner->id,
            'reviewer_id' => $this->reviewer->id,
            'approver_id' => $this->approver->id,
        ]);
    }

    private function makeDoc(string $status): Document
    {
        $this->actingAs($this->owner);

        return Document::create([
            'type' => 'System Procedure',
            'title' => 'Supplier Evaluation',
            'code' => 'SP-PUR-01',
            'section_id' => $this->section->id,
            'revision_number' => '0',
            'objective' => 'Objective',
            'scope' => 'Scope',
            'status' => $status,
        ]);
    }

    private function profilePayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'first_name' => $user->first_name,
            'middle_name' => $user->middle_name, // the form always sends it, even when blank
            'last_name' => $user->last_name,
            'position' => $user->fresh()->position, // the 'Staff' default is set by the database, not the factory
            'username' => $user->username,
            'email' => $user->email,
        ], $overrides);
    }

    public function test_a_user_cannot_view_or_change_someone_elses_profile(): void
    {
        $this->actingAs($this->reviewer);

        $this->get(route('profile.edit', $this->approver))->assertForbidden();

        $this->put(route('profile.update', $this->approver), $this->profilePayload($this->approver, [
            'email' => 'attacker@example.com',
        ]))->assertForbidden();

        $this->put(route('profile.password.update', $this->approver), [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertForbidden();

        $this->assertNotSame('attacker@example.com', $this->approver->fresh()->email);
    }

    public function test_users_in_another_company_cannot_change_a_profile(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->put(route('profile.update', $this->approver), $this->profilePayload($this->approver))
            ->assertForbidden();
    }

    public function test_uploading_a_signature_is_logged_and_keeps_the_previous_file(): void
    {
        Storage::fake('public');
        $this->actingAs($this->approver);

        $this->put(route('profile.update', $this->approver), $this->profilePayload($this->approver, [
            'signature' => UploadedFile::fake()->image('first.png'),
        ]))->assertRedirect();
        $first = $this->approver->fresh()->signature_path;

        $this->put(route('profile.update', $this->approver), $this->profilePayload($this->approver, [
            'signature' => UploadedFile::fake()->image('second.png'),
        ]))->assertRedirect();

        Storage::disk('public')->assertExists($first);

        $logs = ActivityLog::where('document_type', 'user')->where('document_id', $this->approver->id)->orderBy('id')->get();
        $this->assertSame(['uploaded signature', 'replaced signature'], $logs->pluck('action')->all());
        $this->assertStringContainsString($first, $logs->last()->remarks);
    }

    public function test_only_admin_or_document_controller_can_change_section_roles(): void
    {
        $payload = [
            'title' => $this->section->title,
            'process_owner_id' => $this->owner->id,
            'reviewer_id' => $this->reviewer->id,
            'approver_id' => $this->owner->id,
        ];

        $this->actingAs($this->owner)
            ->putJson(route('document.system_procedures_section.update', $this->section), $payload)
            ->assertForbidden();
        $this->assertSame($this->approver->id, $this->section->fresh()->approver_id);

        $this->actingAs($this->controller)
            ->putJson(route('document.system_procedures_section.update', $this->section), $payload)
            ->assertOk();
        $this->assertSame($this->owner->id, $this->section->fresh()->approver_id);

        $log = ActivityLog::where('document_type', 'section')->where('document_id', $this->section->id)->sole();
        $this->assertSame('changed section role', $log->action);
        $this->assertStringContainsString('Approver changed from '.$this->approver->fullname().' to '.$this->owner->fullname(), $log->description);
        $this->assertSame($this->controller->id, $log->user_id);
    }

    public function test_section_roles_only_accept_users_from_the_same_company(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($this->controller)
            ->putJson(route('document.system_procedures_section.update', $this->section), [
                'title' => $this->section->title,
                'approver_id' => $outsider->id,
            ])
            ->assertJsonValidationErrors('approver_id');

        $this->assertSame($this->approver->id, $this->section->fresh()->approver_id);
    }

    public function test_signatories_stay_with_who_signed_after_section_roles_change(): void
    {
        $doc = $this->makeDoc('Active');
        foreach ([
            'submitted for review' => $this->owner,
            'review passed' => $this->reviewer,
            'approved' => $this->approver,
        ] as $action => $user) {
            ActivityLog::create([
                'action' => $action,
                'description' => $action,
                'document_id' => $doc->id,
                'document_type' => 'system_procedure',
                'user_id' => $user->id,
            ]);
        }

        $newApprover = User::factory()->create(['company_id' => $this->company->id]);
        $this->section->update(['approver_id' => $newApprover->id]);

        $signatories = $doc->fresh()->signatories();

        $this->assertTrue($signatories['prepared']['user']->is($this->owner));
        $this->assertTrue($signatories['reviewed']['user']->is($this->reviewer));
        $this->assertTrue($signatories['approved']['user']->is($this->approver));
    }

    public function test_unsigned_steps_show_the_current_role_holder(): void
    {
        $doc = $this->makeDoc('Draft');

        $signatories = $doc->signatories();

        $this->assertNull($signatories['approved']['log']);
        $this->assertTrue($signatories['approved']['user']->is($this->approver));
    }

    public function test_only_the_process_owner_or_document_controller_can_archive_a_procedure(): void
    {
        $doc = $this->makeDoc('Active');

        $this->actingAs($this->reviewer)
            ->delete(route('document.system_procedures.destroy', $doc), ['delete_justification' => 'Not needed any more'])
            ->assertForbidden();

        $this->assertNotSoftDeleted($doc);
    }

    public function test_only_the_document_controller_can_view_revision_history(): void
    {
        $doc = $this->makeDoc('Active');

        $this->actingAs($this->owner)
            ->get(route('document.system_procedures.rev_history', $doc->code))
            ->assertForbidden();

        $this->actingAs($this->controller)
            ->get(route('document.system_procedures.rev_history', $doc->code))
            ->assertOk();
    }
}
