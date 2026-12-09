<?php

namespace Tests\Feature;

use App\Mail\InvitationMail;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationExpiryTest extends TestCase
{
    use RefreshDatabase;

    private Company $client;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $fcu = Company::factory()->create();
        $this->client = Company::factory()->create();
        $this->admin = User::factory()->create(['company_id' => $fcu->id, 'role' => 'Admin']);
    }

    private function saveInvite(): Invitation
    {
        $this->actingAs($this->admin)
            ->post(route('admin.client.invite', $this->client), ['email' => 'new@client.test', 'role' => 'Document Controller'])
            ->assertSessionHas('success');

        return Invitation::where('email', 'new@client.test')->firstOrFail();
    }

    private function send(Invitation $invitation): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.client.send-invite', $invitation))
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_link_is_valid_for_a_month_from_sending(): void
    {
        Mail::fake();
        $this->freezeSecond();
        $invitation = $this->saveInvite();

        // Admin only gets round to sending it 40 days after creating it.
        $this->travel(40)->days();
        $this->send($invitation);

        $invitation->refresh();
        $this->assertTrue($invitation->sent_out);
        $this->assertTrue($invitation->expires_at->eq(now()->addMonth()));

        $expectedLine = now()->addMonth()->format('F j, Y \a\t g:i A');
        Mail::assertSent(InvitationMail::class, fn ($mail) => str_contains($mail->render(), $expectedLine));

        // Still works close to the end of the month.
        $this->travel(29)->days();
        auth()->logout();
        $this->get(route('register', ['token' => $invitation->token]))->assertOk();
    }

    public function test_link_expires_a_month_after_sending(): void
    {
        Mail::fake();
        $invitation = $this->saveInvite();
        $this->send($invitation);

        $this->travelTo($invitation->refresh()->expires_at->copy()->addMinute());
        auth()->logout();

        $this->get(route('register', ['token' => $invitation->token]))->assertForbidden();
    }

    public function test_unknown_token_on_register_submit_is_rejected_not_a_server_error(): void
    {
        $this->post('/register', [
            'first_name' => 'A', 'last_name' => 'B', 'position' => 'Engineer', 'username' => 'ab', 'email' => 'ab@client.test',
            'password' => 'secret1', 'password_confirmation' => 'secret1',
            'role' => 'Document Controller', 'company_id' => $this->client->id, 'token' => 'nope',
        ])->assertSessionHasErrors('token');

        $this->assertDatabaseMissing('users', ['email' => 'ab@client.test']);
    }
}
