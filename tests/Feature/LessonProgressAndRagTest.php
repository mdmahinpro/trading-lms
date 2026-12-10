<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\RagDocument;
use App\Models\Setting;
use App\Models\User;
use App\Services\RagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LessonProgressAndRagTest extends TestCase
{
    use RefreshDatabase;

    private function enrolledStudent(): array
    {
        $state = $this->freshSeed();

        $course = Course::where('price', 0)->orderBy('position')->firstOrFail();
        $lesson = $course->modules->flatMap->lessons->firstOrFail();

        $user = User::create([
            'name' => 'Student',
            'email' => 'student-'.uniqid().'@test.com',
            'phone' => '1',
            'password' => bcrypt('Password123'),
            'status' => User::APPROVED,
        ]);
        Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return [$user, $course, $lesson];
    }

    private function freshSeed(): void
    {
        $this->seed();
    }

    public function test_lesson_page_shows_a_mark_complete_button(): void
    {
        [$user, $course, $lesson] = $this->enrolledStudent();
        $lesson->update(['youtube_video_id' => 'aqz-KE-bpKQ']);

        $this->actingAs($user)
            ->get(route('learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->assertSee('Mark as complete')
            ->assertSee('id="mark-complete"', false)
            // Each sidebar lesson carries an id so the tick can update live on completion.
            ->assertSee('data-lesson-id="'.$lesson->id.'"', false)
            ->assertSee('id="course-progress-label"', false);
    }

    public function test_test_accounts_exist_and_can_log_in(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@techely.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue((bool) $admin->is_admin);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('admin@techely.com', $admin->password));

        $student = User::where('email', 'user@techely.com')->first();
        $this->assertNotNull($student);
        $this->assertFalse((bool) $student->is_admin);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('user@techely.com', $student->password));

        $this->post('/login', ['email' => 'user@techely.com', 'password' => 'user@techely.com'])
            ->assertRedirect();
        $this->assertTrue(auth()->check());
    }

    public function test_student_can_manually_mark_a_lesson_complete(): void
    {
        [$user, , $lesson] = $this->enrolledStudent();

        $this->actingAs($user)->postJson(route('learn.progress'), [
            'lesson_id' => $lesson->id,
            'watch_seconds' => 5,
            'percent' => 3,
            'complete' => true,
        ])->assertOk()->assertJson(['completed' => true]);

        $this->assertNotNull(
            LessonProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->value('completed_at')
        );
    }

    public function test_watching_95_percent_completes_automatically(): void
    {
        [$user, , $lesson] = $this->enrolledStudent();

        $this->actingAs($user)->postJson(route('learn.progress'), [
            'lesson_id' => $lesson->id,
            'watch_seconds' => 60,
            'percent' => 96,
        ])->assertOk()->assertJson(['completed' => true]);
    }

    public function test_chat_answers_from_the_knowledge_base_without_an_api_key(): void
    {
        Setting::set('rag.enabled', '1', 'boolean', 'support');
        Setting::set('rag.openai_key', '', 'string', 'support');

        RagDocument::query()->update(['is_active' => false]);
        $doc = RagDocument::create(['title' => 'Guide', 'filename' => 'guide.txt', 'is_active' => true]);

        (new RagService())->reindex($doc,
            "Q: What payment methods do you accept?\n"
            ."A: We accept mobile payments through bKash and Nagad. Submit your transaction ID after paying.\n"
            ."Q: Can I get a refund?\n"
            ."A: Course fees are non-refundable once a batch has started.");

        $reply = $this->postJson(route('chat.ai'), [
            'message' => 'What payment methods do you accept?',
            'token' => 'tok-test-123',
        ])->assertOk()->json('answer');

        // A natural, human reply — not a raw document dump.
        $this->assertStringContainsString('bKash and Nagad', $reply);
        $this->assertStringNotContainsString('From the course guide', $reply);
        $this->assertStringNotContainsString('Q:', $reply);

        // Off-topic questions must fall back, never invent an answer.
        Setting::set('rag.fallback', 'Sorry, I do not know that.', 'text', 'support');
        $this->postJson(route('chat.ai'), [
            'message' => 'Who won the 2018 World Cup?',
            'token' => 'tok-test-123',
        ])->assertOk()->assertJson(['answer' => 'Sorry, I do not know that.']);
    }

    public function test_rag_admin_settings_can_be_saved(): void
    {
        $this->seed();
        $admin = User::where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)->put(route('admin.rag.settings'), [
            'enabled' => '1',
            'openai_key' => 'sk-test-123',
            'base_url' => 'https://api.openai.com/v1',
            'chat_model' => 'gpt-4o-mini',
            'embedding_model' => 'text-embedding-3-small',
            'fallback' => 'Sorry, please contact support.',
        ])->assertRedirect();

        $this->assertSame('sk-test-123', Setting::get('rag.openai_key'));
        $this->assertSame('Sorry, please contact support.', Setting::get('rag.fallback'));
    }

    public function test_putting_a_video_id_on_a_lesson_then_importing_a_playlist_creates_lessons(): void
    {
        $this->seed();
        $admin = User::where('is_admin', true)->firstOrFail();
        $course = Course::where('price', '>', 0)->firstOrFail();

        // The RSS feed is used when no API key is configured — mock it.
        Setting::set('stats.youtube_api_key', '', 'string', 'stats');
        Http::fake([
            'youtube.com/feeds/videos.xml*' => Http::response($this->rssFeed(['vid11111111', 'vid22222222']), 200),
        ]);

        $this->actingAs($admin)->post(route('admin.courses.sync-youtube', $course), [
            'playlist' => 'https://www.youtube.com/playlist?list=PLtestListID12345',
        ])->assertRedirect();

        $ids = $course->modules()->get()->flatMap->lessons->pluck('youtube_video_id')->all();
        $this->assertContains('vid11111111', $ids);
        $this->assertContains('vid22222222', $ids);
        $this->assertSame('PLtestListID12345', $course->fresh()->playlist_id);
    }

    private function rssFeed(array $ids): string
    {
        $entries = '';
        foreach ($ids as $i => $id) {
            $entries .= "<entry><yt:videoId>{$id}</yt:videoId><title>Lesson {$i}</title></entry>";
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">'
            .$entries.'</feed>';
    }
}
