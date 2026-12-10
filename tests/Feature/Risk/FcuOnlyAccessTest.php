<?php

namespace Tests\Feature\Risk;

use App\Models\ClientUser;
use App\Models\Company;
use App\Models\Risk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FcuOnlyAccessTest extends TestCase
{
    use RefreshDatabase;

    private Company $fcu;

    private Company $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fcu = Company::factory()->create();
        $this->client = Company::factory()->create();
        $this->assertSame(1, $this->fcu->id);
    }

    public function test_fcu_staff_can_open_risk_management(): void
    {
        $this->actingAs(User::factory()->create(['company_id' => $this->fcu->id]));

        $this->get(route('dashboard'))->assertOk()->assertSee('Risk Management');
        foreach (['risk.index', 'risk.dashboard', 'risk.create', 'soar.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_client_staff_are_locked_out_of_risk_management(): void
    {
        $this->actingAs(User::factory()->create(['company_id' => $this->client->id, 'role' => 'Admin']));

        $this->get(route('dashboard'))->assertOk()->assertDontSee('Risk Management');
        foreach (['risk.index', 'risk.dashboard', 'risk.create', 'risk.matrix-settings.edit', 'soar.index', 'risk.export.csv'] as $route) {
            $this->get(route($route))->assertForbidden();
        }

        $this->post(route('risk.store'), [
            'type' => 'risk',
            'source' => 'internal_issue',
            'description' => 'Should not be created',
        ])->assertForbidden();
        $this->assertSame(0, Risk::withoutGlobalScopes()->count());
    }

    public function test_a_client_space_has_no_risk_management_even_for_an_fcu_consultant(): void
    {
        $consultant = User::factory()->create(['company_id' => $this->fcu->id]);
        ClientUser::create(['user_id' => $consultant->id, 'company_id' => $this->client->id, 'status' => 'active']);
        $clientRisk = Risk::factory()->create(['company_id' => $this->client->id]);

        $inClientSpace = fn () => $this->actingAs($consultant)->withSession(['active_client_id' => $this->client->id]);

        $inClientSpace()->get(route('dashboard'))->assertOk()->assertDontSee('Risk Management');
        foreach (['risk.index', 'risk.dashboard', 'risk.create', 'risk.matrix-settings.edit', 'soar.index', 'risk.export.csv'] as $route) {
            $inClientSpace()->get(route($route))->assertForbidden();
        }
        $inClientSpace()->get(route('risk.show', $clientRisk))->assertForbidden();
        $inClientSpace()->post(route('risk.store'), [
            'type' => 'risk',
            'source' => 'internal_issue',
            'description' => 'Should not be created',
        ])->assertForbidden();

        $this->assertSame(1, Risk::withoutGlobalScopes()->count());
    }

    public function test_the_consultant_gets_risk_management_back_on_returning_to_fcus_space(): void
    {
        $consultant = User::factory()->create(['company_id' => $this->fcu->id]);
        ClientUser::create(['user_id' => $consultant->id, 'company_id' => $this->client->id, 'status' => 'active']);

        $this->actingAs($consultant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Risk Management');
        $this->get(route('risk.index'))->assertOk();
    }

    public function test_new_clients_get_no_risk_data(): void
    {
        $admin = User::factory()->create(['company_id' => $this->fcu->id, 'role' => 'Admin']);

        $this->actingAs($admin)->post(route('admin.client.store'), [
            'name' => 'Newco',
            'subscription_plan' => 'Basic',
            'subscription_status' => 'active',
            'hex_code' => '#575df9',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $newco = Company::where('name', 'Newco')->firstOrFail();
        $this->assertDatabaseMissing('risk_matrix_settings', ['company_id' => $newco->id]);
    }

    public function test_treatment_assignment_mail_skips_client_staff(): void
    {
        Mail::fake();

        $fcuStaff = User::factory()->create(['company_id' => $this->fcu->id, 'role' => 'Document Controller']);
        $clientStaff = User::factory()->create(['company_id' => $this->client->id]);
        $risk = Risk::factory()->create(['company_id' => $this->fcu->id]);

        $this->actingAs($fcuStaff)
            ->post(route('risk.treatments.store', $risk), [
                'option' => 'reduce',
                'action' => 'Fix it',
                'responsible_id' => $clientStaff->id,
            ])
            ->assertRedirect(route('risk.show', $risk));

        Mail::assertNothingSent();
    }
}
