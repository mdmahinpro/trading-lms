<?php

namespace Tests\Feature;

use App\Mail\SystemTestMail;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SystemStatusTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'status' => 'approved',
        ]);

        $this->actingAs($admin);

        return $admin;
    }

    public function test_admin_can_open_the_system_status_page(): void
    {
        $this->admin();

        $this->get(route('admin.system.index'))
            ->assertOk()
            ->assertSee('System Status');
    }

    public function test_a_regular_student_cannot_open_the_system_status_page(): void
    {
        $student = User::factory()->create([
            'is_admin' => false,
            'status' => 'approved',
        ]);

        $this->actingAs($student)
            ->get(route('admin.system.index'))
            ->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('admin.system.index'))->assertRedirect('/login');
    }

    public function test_the_status_page_reports_the_app_url(): void
    {
        config(['app.url' => 'https://trustincomeidea.com']);

        $this->admin();

        $this->get(route('admin.system.index'))
            ->assertOk()
            ->assertSee('https://trustincomeidea.com');
    }

    public function test_a_localhost_app_url_is_flagged_as_a_problem(): void
    {
        config(['app.url' => 'http://127.0.0.1:8010']);

        $this->admin();

        $this->get(route('admin.system.index'))
            ->assertOk()
            ->assertSee('APP_URL still points at a local computer');
    }

    public function test_debug_mode_on_is_flagged_as_a_problem(): void
    {
        config(['app.debug' => true]);

        $this->admin();

        $this->get(route('admin.system.index'))
            ->assertOk()
            ->assertSee('Debug mode is ON');
    }

    public function test_admin_can_turn_maintenance_mode_on(): void
    {
        $this->admin();

        $this->post(route('admin.system.maintenance'), ['enabled' => '1'])
            ->assertRedirect();

        $this->assertSame('1', Setting::get('site.maintenance'));
    }

    public function test_admin_can_turn_maintenance_mode_off(): void
    {
        Setting::set('site.maintenance', '1', 'boolean', 'system');

        $this->admin();

        $this->post(route('admin.system.maintenance'), ['enabled' => '0'])
            ->assertRedirect();

        $this->assertSame('0', Setting::get('site.maintenance'));
    }

    public function test_maintenance_mode_shows_a_holding_page_to_visitors(): void
    {
        Setting::set('site.maintenance', '1', 'boolean', 'system');
        Setting::set('site.maintenance_message', 'Back in an hour.', 'text', 'system');

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('Back in an hour.');
    }

    public function test_maintenance_mode_lets_admins_still_work(): void
    {
        Setting::set('site.maintenance', '1', 'boolean', 'system');

        $this->admin();

        $this->get(route('admin.system.index'))->assertOk();
    }

    public function test_an_admin_can_turn_maintenance_mode_back_off(): void
    {
        // This is the lockout case: if the admin cannot reach the screen
        // while maintenance is on, they can never turn it off again.
        Setting::set('site.maintenance', '1', 'boolean', 'system');

        $this->admin();

        $this->get(route('admin.system.index'))
            ->assertOk()
            ->assertSee('Turn maintenance mode OFF');

        $this->post(route('admin.system.maintenance'), ['enabled' => '0'])
            ->assertRedirect();

        $this->assertSame('0', Setting::get('site.maintenance'));
    }

    public function test_an_admin_reaching_the_admin_area_is_not_blocked(): void
    {
        Setting::set('site.maintenance', '1', 'boolean', 'system');

        $this->admin();

        // The dashboard must load, otherwise the owner cannot even see what
        // is wrong.
        $this->get('/admin')->assertOk();
    }

    public function test_maintenance_mode_does_not_block_the_health_check(): void
    {
        Setting::set('site.maintenance', '1', 'boolean', 'system');

        // A deploy health-checks this endpoint. If maintenance mode broke it,
        // every deploy would roll itself back.
        $this->get('/up')->assertOk();
    }

    public function test_maintenance_mode_is_off_by_default(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_a_student_is_shown_the_holding_page_when_maintenance_is_on(): void
    {
        Setting::set('site.maintenance', '1', 'boolean', 'system');

        $student = User::factory()->create([
            'is_admin' => false,
            'status' => 'approved',
        ]);

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertStatus(503);
    }

    public function test_admin_can_send_a_test_email(): void
    {
        Mail::fake();

        $this->admin();

        $this->post(route('admin.system.test-email'), ['to' => 'owner@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status');

        Mail::assertSent(SystemTestMail::class, function (SystemTestMail $mail) {
            return $mail->hasTo('owner@example.com');
        });
    }

    public function test_the_admin_sidebar_links_to_the_system_status_page(): void
    {
        $this->admin();

        $this->get('/admin')
            ->assertOk()
            ->assertSee('System Status');
    }
}
