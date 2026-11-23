<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Support\HelpArticles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Company::factory()->create(['id' => 1]); // the host company
        $company = Company::factory()->create();
        $this->user = User::factory()->create(['company_id' => $company->id]);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('help.index'))->assertRedirect(route('login'));
        $this->get(route('help.show', 'upload-e-signature'))->assertRedirect(route('login'));
    }

    public function test_the_help_index_lists_every_article(): void
    {
        $response = $this->actingAs($this->user)->get(route('help.index'))->assertOk();

        foreach (HelpArticles::CATEGORIES as $category => $articles) {
            $response->assertSee($category);

            foreach ($articles as $slug => $article) {
                $response->assertSee($article['title'])
                    ->assertSee(route('help.show', $slug), false);
            }
        }
    }

    public function test_every_article_renders(): void
    {
        foreach (HelpArticles::CATEGORIES as $articles) {
            foreach ($articles as $slug => $article) {
                $this->actingAs($this->user)
                    ->get(route('help.show', $slug))
                    ->assertOk()
                    ->assertSee($article['title']);
            }
        }
    }

    public function test_an_unknown_article_is_not_found(): void
    {
        $this->actingAs($this->user)->get(route('help.show', 'no-such-article'))->assertNotFound();
    }

    public function test_the_profile_page_links_to_the_signature_article(): void
    {
        $this->actingAs($this->user)
            ->get(route('profile.edit', $this->user))
            ->assertOk()
            ->assertSee(route('help.show', 'upload-e-signature'), false);
    }
}
