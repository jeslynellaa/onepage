<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountStatusTest extends TestCase
{
    use RefreshDatabase;

    private function hostCompany(): Company
    {
        // Occupy id 1 so client companies created afterwards aren't the host.
        return Company::factory()->create(['id' => 1, 'subscription_status' => 'Inactive']);
    }

    private function login(User $user, string $password = 'password')
    {
        return $this->post('/login', ['email' => $user->email, 'password' => $password]);
    }

    public function test_active_user_can_log_in(): void
    {
        $this->hostCompany();
        $user = User::factory()->create();

        $this->login($user)->assertRedirect('dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_capitalised_active_subscription_from_client_form_is_accepted(): void
    {
        $this->hostCompany();
        $company = Company::factory()->create(['subscription_status' => 'Active']);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->login($user)->assertRedirect('dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $this->hostCompany();
        $user = User::factory()->create(['active' => false]);

        $this->login($user)->assertSessionHasErrors(['email' => 'Your account has been deactivated. Contact your company\'s admin for help.']);
        $this->assertGuest();
    }

    public function test_deactivated_user_with_wrong_password_gets_generic_error(): void
    {
        $this->hostCompany();
        $user = User::factory()->create(['active' => false]);

        $this->login($user, 'wrong-password')->assertSessionHasErrors(['email' => 'Invalid credentials.']);
        $this->assertGuest();
    }

    public function test_user_of_inactive_company_cannot_log_in(): void
    {
        $this->hostCompany();
        $company = Company::factory()->create(['subscription_status' => 'Inactive']);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->login($user)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_of_lapsed_subscription_cannot_log_in(): void
    {
        $this->hostCompany();
        $company = Company::factory()->create(['subscription_ends_at' => now()->subDay()]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->login($user)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_host_company_is_never_locked_out_by_subscription(): void
    {
        $host = $this->hostCompany();
        $admin = User::factory()->create(['company_id' => $host->id, 'role' => 'Admin']);

        $this->login($admin)->assertRedirect('dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_deactivated_mid_session_is_logged_out_on_next_request(): void
    {
        $this->hostCompany();
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->update(['active' => false]);

        $this->get('/dashboard')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    private function hostAdmin(): User
    {
        return User::factory()->create(['company_id' => $this->hostCompany()->id, 'role' => 'Admin']);
    }

    public function test_admin_can_deactivate_and_reactivate_a_client_user(): void
    {
        $admin = $this->hostAdmin();
        $client = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $client->id]);

        $this->actingAs($admin)
            ->put(route('admin.client.users.status', [$client, $user]))
            ->assertSessionHas('success');
        $this->assertFalse($user->fresh()->active);

        $this->actingAs($admin)
            ->put(route('admin.client.users.status', [$client, $user]))
            ->assertSessionHas('success');
        $this->assertTrue($user->fresh()->active);
    }

    public function test_client_view_shows_status_and_toggle(): void
    {
        $admin = $this->hostAdmin();
        $client = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $client->id, 'active' => false]);

        $this->actingAs($admin)
            ->get(route('admin.client.view', $client))
            ->assertOk()
            ->assertSee('Inactive')
            ->assertSee(route('admin.client.users.status', [$client, $user]));
    }

    public function test_non_admin_cannot_change_user_status(): void
    {
        $this->hostCompany();
        $client = Company::factory()->create();
        $clientAdmin = User::factory()->create(['company_id' => $client->id, 'role' => 'Admin']);
        $user = User::factory()->create(['company_id' => $client->id]);

        $this->actingAs($clientAdmin)
            ->put(route('admin.client.users.status', [$client, $user]))
            ->assertForbidden();
        $this->assertTrue($user->fresh()->active);
    }

    public function test_user_must_belong_to_the_client_in_the_url(): void
    {
        $admin = $this->hostAdmin();
        $client = Company::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('admin.client.users.status', [$client, $otherUser]))
            ->assertNotFound();
        $this->assertTrue($otherUser->fresh()->active);
    }

    public function test_admin_cannot_deactivate_themselves(): void
    {
        $admin = $this->hostAdmin();

        $this->actingAs($admin)
            ->put(route('admin.client.users.status', [$admin->company_id, $admin]))
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->active);
    }

    public function test_auth_check_poll_returns_401_once_deactivated(): void
    {
        $this->hostCompany();
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->getJson('/auth-check')->assertOk();

        $user->update(['active' => false]);

        $this->getJson('/auth-check')->assertUnauthorized();
        $this->assertGuest();
    }
}
