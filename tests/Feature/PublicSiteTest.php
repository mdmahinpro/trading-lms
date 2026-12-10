<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\VipMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('Premium Monthly Rewards')->assertDontSee('Call Us');
    }

    public function test_home_has_no_phone_number_and_no_enroll_cta(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertDoesNotMatchRegularExpression('/\+?880\d{8,}|wa\.me|tel:/', $html);
        $this->assertStringNotContainsString('>Enroll<', $html);
    }

    public function test_courses_page_lists_free_course_first(): void
    {
        $html = $this->get('/courses')->getContent();
        $free = strpos($html, 'Premium Live Trade Support');
        $paid = strpos($html, 'Forex Trading Advance Course');
        $this->assertNotFalse($free);
        $this->assertNotFalse($paid);
        $this->assertLessThan($paid, $free);
    }

    public function test_course_detail_has_countdown(): void
    {
        $course = Course::where('slug', 'forex-trading-advance-course')->firstOrFail();
        $this->get(route('courses.show', $course))->assertOk()->assertSee('Next batch starts in');
    }

    public function test_vip_check_returns_active_for_known_member(): void
    {
        VipMember::create(['broker' => 'exness', 'account_id' => 'ABC123', 'email' => 'vip@test.com', 'status' => 'active']);
        $this->postJson('/vip/check', ['broker' => 'exness', 'account_id' => 'ABC123', 'email' => 'vip@test.com'])
            ->assertOk()->assertJson(['status' => 'active']);
    }

    public function test_vip_check_returns_not_found_for_unknown(): void
    {
        $this->postJson('/vip/check', ['broker' => 'exness', 'account_id' => 'NOPE', 'email' => 'nobody@test.com'])
            ->assertOk()->assertJson(['status' => 'not_found']);
    }

    public function test_vip_check_wrong_email_is_not_found(): void
    {
        VipMember::create(['broker' => 'exness', 'account_id' => 'ABC123', 'email' => 'vip@test.com', 'status' => 'active']);
        $this->postJson('/vip/check', ['broker' => 'exness', 'account_id' => 'ABC123', 'email' => 'wrong@test.com'])
            ->assertOk()->assertJson(['status' => 'not_found']);
    }
}
