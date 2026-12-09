<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use App\Services\DemoProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A user's job title (position) is separate from their account role: it's what prints under
 * their signature on documents, so it must be saved wherever a user is created or edited.
 */
class UserPositionTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_from_an_invite_saves_the_job_title(): void
    {
        Company::factory()->create();
        $client = Company::factory()->create();

        Invitation::create([
            'email' => 'new@client.test',
            'role' => 'User',
            'token' => 'valid-token',
            'sent_out' => true,
            'expires_at' => now()->addMonth(),
            'company_id' => $client->id,
        ]);

        $this->post('/register', [
            'first_name' => 'Ana', 'last_name' => 'Reyes', 'position' => 'Operations Manager',
            'username' => 'ana', 'email' => 'new@client.test',
            'password' => 'secret1', 'password_confirmation' => 'secret1',
            'role' => 'User', 'company_id' => $client->id, 'token' => 'valid-token',
        ])->assertRedirect('dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'new@client.test',
            'position' => 'Operations Manager',
            'role' => 'User',
        ]);
    }

    public function test_registering_requires_a_job_title(): void
    {
        $this->post('/register', [
            'first_name' => 'Ana', 'last_name' => 'Reyes',
            'username' => 'ana', 'email' => 'new@client.test',
            'password' => 'secret1', 'password_confirmation' => 'secret1',
            'role' => 'User', 'company_id' => 1, 'token' => 'nope',
        ])->assertSessionHasErrors('position');
    }

    public function test_user_can_change_their_job_title_without_touching_their_role(): void
    {
        $user = User::factory()->create(['role' => 'Document Controller', 'position' => 'Staff']);

        $this->actingAs($user)->put(route('profile.update', $user), [
            'first_name' => $user->first_name,
            'middle_name' => '',
            'last_name' => $user->last_name,
            'position' => 'QMS Head',
            'username' => $user->username,
            'email' => $user->email,
        ])->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('QMS Head', $user->position);
        $this->assertSame('Document Controller', $user->role);
    }

    public function test_demo_personas_keep_their_job_titles(): void
    {
        $company = (new DemoProvisioner)->provision('Acme (Demo)', 72);

        foreach (DemoProvisioner::PERSONAS as $role => $persona) {
            $this->assertDatabaseHas('users', [
                'company_id' => $company->id,
                'role' => $role,
                'position' => $persona['position'],
            ]);
        }
    }
}
