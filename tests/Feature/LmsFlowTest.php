<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LmsFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function student(): User
    {
        return User::create(['name' => 'S','email' => 's@test.com','phone'=>'1','password'=>bcrypt('Password123'),'status'=>User::PENDING]);
    }

    public function test_pending_user_cannot_log_in(): void
    {
        $this->student();
        $this->post('/login', ['email' => 's@test.com', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_is_pending(): void
    {
        $this->post('/register', ['name'=>'New','email'=>'n@test.com','phone'=>'1','password'=>'Password123','password_confirmation'=>'Password123'])
            ->assertRedirect('/login');
        $this->assertDatabaseHas('users', ['email'=>'n@test.com','status'=>'pending']);
    }

    public function test_approved_student_can_view_dashboard_but_not_lesson_without_enrollment(): void
    {
        $u = $this->student(); $u->update(['status'=>User::APPROVED]);
        $course = Course::first();
        $lesson = $course->modules->flatMap->lessons->first();
        $this->actingAs($u)->get('/dashboard')->assertOk();
        $this->actingAs($u)->get(route('learn.lesson', [$course, $lesson]))->assertForbidden();
    }

    public function test_paid_enrollment_cannot_be_approved_without_payment(): void
    {
        $admin = User::where('is_admin', true)->first();
        $u = $this->student(); $u->update(['status'=>User::APPROVED]);
        $course = Course::where('price', '>', 0)->first();
        $e = Enrollment::create(['user_id'=>$u->id,'course_id'=>$course->id,'status'=>'pending']);
        $this->actingAs($admin)->post("/admin/enrollments/{$e->id}/approve")->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('enrollments', ['id'=>$e->id,'status'=>'pending']);
    }

    public function test_lesson_progress_marks_completed_at_95_percent(): void
    {
        $u = $this->student(); $u->update(['status'=>User::APPROVED]);
        $course = Course::where('price', 0)->first();
        Enrollment::create(['user_id'=>$u->id,'course_id'=>$course->id,'status'=>'approved']);
        $lesson = $course->modules->flatMap->lessons->first();
        $this->actingAs($u)->postJson('/learn/progress', ['lesson_id'=>$lesson->id,'watch_seconds'=>100,'percent'=>50])
            ->assertJson(['completed'=>false]);
        $this->actingAs($u)->postJson('/learn/progress', ['lesson_id'=>$lesson->id,'watch_seconds'=>290,'percent'=>96])
            ->assertJson(['completed'=>true]);
        $this->assertNotNull($u->progress()->where('lesson_id',$lesson->id)->value('completed_at'));
    }

    public function test_paid_enrollment_with_verified_payment_can_be_approved(): void
    {
        $admin = User::where('is_admin', true)->first();
        $u = $this->student(); $u->update(['status'=>User::APPROVED]);
        $course = Course::where('price', '>', 0)->first();
        $e = Enrollment::create(['user_id'=>$u->id,'course_id'=>$course->id,'status'=>'pending']);
        Payment::create(['enrollment_id'=>$e->id,'method'=>'bkash','trx_id'=>'X1','amount'=>$course->price,'status'=>'verified']);
        $this->actingAs($admin)->post("/admin/enrollments/{$e->id}/approve");
        $this->assertDatabaseHas('enrollments', ['id'=>$e->id,'status'=>'approved']);
    }

    public function test_ai_chat_returns_fallback_without_knowledge_base(): void
    {
        $this->postJson('/chat/ai', ['message'=>'What is the price?', 'token'=>str_repeat('a', 32)])
            ->assertOk()->assertJsonFragment(['answer' => "I don't have that information in the course guide — please contact support."]);
    }

    public function test_admin_area_requires_admin(): void
    {
        $u = $this->student(); $u->update(['status'=>User::APPROVED]);
        $this->actingAs($u)->get('/admin')->assertForbidden();
    }

    public function test_guest_cannot_open_chat_ticket_without_name(): void
    {
        $this->postJson('/chat/ticket', ['email'=>'x@y.com','message'=>'hello there friend'])->assertStatus(422);
    }
}
