<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Covers the content-page editor. Pages are addressed by their key
 * (about, terms, privacy), not by the primary key.
 */
class PageEditorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['status' => User::APPROVED, 'is_admin' => true]);
    }

    private function makePage(string $key = 'about'): Page
    {
        return Page::create([
            'key' => $key,
            'title' => ucfirst($key),
            'body' => '<p>Body for '.$key.'</p>',
            'meta_description' => 'Meta for '.$key,
        ]);
    }

    public function test_the_admin_can_open_a_page_editor_by_key(): void
    {
        $page = $this->makePage('privacy');
        $page->update(['title' => 'Privacy Policy']);

        $this->actingAs($this->admin())
            ->get('/admin/pages/privacy/edit')
            ->assertOk()
            ->assertSee('Privacy Policy');
    }

    public function test_the_editor_route_uses_the_key_not_the_id(): void
    {
        $page = $this->makePage('terms');

        // The URL must carry the key, otherwise route-model binding looks the
        // page up by primary key and never matches.
        $url = route('admin.pages.edit', $page);

        $this->assertStringEndsWith('/admin/pages/terms/edit', $url);
        $this->actingAs($this->admin())->get($url)->assertOk();
    }

    public function test_the_admin_can_save_a_page(): void
    {
        $page = $this->makePage('about');

        $this->actingAs($this->admin())
            ->put('/admin/pages/about', [
                'title' => 'About Trust Income Idea',
                'meta_description' => 'Who we are',
                'body' => '<p>Updated body</p>',
            ])
            ->assertRedirect();

        $this->assertSame('About Trust Income Idea', $page->fresh()->title);
        $this->assertSame('<p>Updated body</p>', $page->fresh()->body);
    }

    public function test_the_editor_lists_every_page_for_switching(): void
    {
        $this->makePage('about');
        $this->makePage('terms');

        $this->actingAs($this->admin())
            ->get('/admin/pages/about/edit')
            ->assertOk()
            ->assertSee(route('admin.pages.edit', 'terms'));
    }

    public function test_a_guest_cannot_reach_the_page_editor(): void
    {
        $this->makePage('about');

        $this->get('/admin/pages/about/edit')->assertRedirect('/login');
    }

    public function test_the_public_page_still_renders_by_key(): void
    {
        $this->makePage('privacy');

        $this->get('/p/privacy')
            ->assertOk()
            ->assertSee('Body for privacy');
    }
}
