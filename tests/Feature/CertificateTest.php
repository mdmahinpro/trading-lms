<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Module;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Covers issuing a certificate, generating the PDF and verifying it publicly.
 */
class CertificateTest extends TestCase
{
    use RefreshDatabase;

    private function seedCompletedCourse(): array
    {
        $user = User::factory()->create(['name' => 'Grace Hopper', 'status' => User::APPROVED]);

        $course = Course::create([
            'slug' => 'forex-mastery',
            'title' => 'Forex Mastery',
            'status' => 'published',
            'price' => 99,
            'bullets' => [],
        ]);

        $module = Module::create([
            'course_id' => $course->id,
            'title' => 'Module 1',
            'position' => 1,
        ]);

        $lessons = [];
        foreach (['Lesson One', 'Lesson Two'] as $index => $title) {
            $lessons[] = Lesson::create([
                'module_id' => $module->id,
                'title' => $title,
                'position' => $index + 1,
                'youtube_video_id' => 'vid'.$index,
                'published' => true,
            ]);
        }

        Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'status' => Enrollment::APPROVED,
        ]);

        foreach ($lessons as $lesson) {
            LessonProgress::create([
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
                'watch_seconds' => 600,
                'completed_at' => now(),
            ]);
        }

        return [$user, $course, $lessons];
    }

    public function test_a_certificate_is_issued_for_a_completed_course(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();

        $certificate = app(CertificateService::class)->issue($user, $course);

        $this->assertSame($user->id, $certificate->user_id);
        $this->assertSame($course->id, $certificate->course_id);
        $this->assertSame('Grace Hopper', $certificate->recipient_name);
        $this->assertStringStartsWith('TII-', $certificate->certificate_number);
        $this->assertNotNull($certificate->pdf_path);
        Storage::disk('public')->assertExists($certificate->pdf_path);
    }

    public function test_the_certificate_pdf_is_rendered_on_a_single_page(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();

        $certificate = app(CertificateService::class)->issue($user, $course);

        $pdf = Storage::disk('public')->get($certificate->pdf_path);

        // The certificate body, frame and footer must all fit on one A4
        // landscape sheet. A second page means the footer overflowed.
        $this->assertSame(1, $this->countPdfPages($pdf));
    }

    /**
     * Count the pages in a PDF by counting its /Type /Page objects.
     */
    private function countPdfPages(string $pdf): int
    {
        // dompdf writes one "/Type /Page" per page, and the tree root uses
        // "/Type /Pages" (plural), which must not be counted.
        preg_match_all('#/Type\s*/Page[^s]#', $pdf, $matches);

        return count($matches[0]);
    }

    public function test_a_certificate_cannot_be_issued_for_an_unfinished_course(): void
    {
        [$user, $course] = $this->seedCompletedCourse();

        // Remove one completion.
        LessonProgress::where('user_id', $user->id)->delete();

        $this->expectException(\RuntimeException::class);

        app(CertificateService::class)->issue($user, $course);
    }

    public function test_a_certificate_requires_an_approved_enrolment(): void
    {
        [$user, $course] = $this->seedCompletedCourse();

        Enrollment::where('user_id', $user->id)->update(['status' => Enrollment::PENDING]);

        $this->assertNull(app(CertificateService::class)->approvedEnrollment($user, $course));
    }

    public function test_issuing_twice_does_not_create_a_second_certificate(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();

        $service = app(CertificateService::class);
        $first = $service->issue($user, $course);
        $second = $service->issue($user, $course);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Certificate::count());
    }

    public function test_the_public_verification_page_shows_a_valid_certificate(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();

        $certificate = app(CertificateService::class)->issue($user, $course);

        $response = $this->get(route('certificates.verify', $certificate->certificate_number));

        $response->assertOk();
        $response->assertSee('Valid certificate');
        $response->assertSee('Grace Hopper');
        $response->assertSee('Forex Mastery');
    }

    public function test_the_verification_page_does_not_leak_the_student_email(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();

        $certificate = app(CertificateService::class)->issue($user, $course);

        $response = $this->get(route('certificates.verify', $certificate->certificate_number));

        $response->assertOk();
        $response->assertDontSee($user->email);
    }

    public function test_the_lookup_form_route_finds_a_certificate_by_query_parameter(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();

        $certificate = app(CertificateService::class)->issue($user, $course);

        // The lookup form submits with GET, so the bare path plus a "number"
        // query parameter must resolve the certificate too.
        $response = $this->get(route('certificates.verify.lookup').'?number='.$certificate->certificate_number);

        $response->assertOk();
        $response->assertSee('Valid certificate');
        $response->assertSee('Grace Hopper');
    }

    public function test_the_lookup_form_route_shows_the_form_without_a_number(): void
    {
        $response = $this->get(route('certificates.verify.lookup'));

        $response->assertOk();
        $response->assertSee('Check a certificate');
        $response->assertDontSee('Valid certificate');
    }

    public function test_an_unknown_certificate_number_is_reported_as_not_found(): void
    {
        $response = $this->get(route('certificates.verify', 'TII-2026-999999'));

        $response->assertOk();
        $response->assertSee('No certificate found');
    }

    public function test_a_revoked_certificate_is_reported_as_revoked(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();

        $certificate = app(CertificateService::class)->issue($user, $course);
        $certificate->update(['revoked_at' => now(), 'revoked_reason' => 'Issued in error']);

        $response = $this->get(route('certificates.verify', $certificate->certificate_number));

        $response->assertOk();
        $response->assertSee('Certificate revoked');
        $response->assertDontSee('Valid certificate');
    }

    public function test_only_the_owner_can_download_a_certificate(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();
        $certificate = app(CertificateService::class)->issue($user, $course);

        $other = User::factory()->create(['status' => User::APPROVED]);

        $this->actingAs($other)
            ->get(route('certificates.download', $certificate))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('certificates.download', $certificate))
            ->assertOk();
    }

    public function test_a_guest_is_redirected_to_the_login_page(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();
        $certificate = app(CertificateService::class)->issue($user, $course);

        // The download route sits behind the auth middleware, so a guest is
        // sent to the login page rather than being shown the file.
        $this->get(route('certificates.download', $certificate))
            ->assertRedirect(route('login'));
    }

    public function test_the_student_certificate_page_lists_issued_certificates(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();
        $certificate = app(CertificateService::class)->issue($user, $course);

        $response = $this->actingAs($user)->get(route('certificates.index'));

        $response->assertOk();
        $response->assertSee('Forex Mastery');
        $response->assertSee($certificate->certificate_number);
    }

    public function test_the_issue_command_scopes_to_a_single_user(): void
    {
        Storage::fake('public');

        [$user, $course, $lessons] = $this->seedCompletedCourse();

        // A second student who also completed the course.
        $other = User::factory()->create(['status' => User::APPROVED]);

        Enrollment::create([
            'user_id' => $other->id,
            'course_id' => $course->id,
            'status' => Enrollment::APPROVED,
        ]);

        foreach ($lessons as $lesson) {
            LessonProgress::create([
                'user_id' => $other->id,
                'lesson_id' => $lesson->id,
                'watch_seconds' => 600,
                'completed_at' => now(),
            ]);
        }

        $this->artisan('certificates:issue', ['--user' => $other->email])
            ->assertSuccessful();

        // Only the scoped student received a certificate.
        $this->assertSame(1, Certificate::count());
        $this->assertSame($other->id, Certificate::first()->user_id);
        $this->assertSame(0, $user->certificates()->count());
    }

    public function test_the_issue_command_issues_for_everyone_when_no_user_is_given(): void
    {
        Storage::fake('public');

        [$user, $course, $lessons] = $this->seedCompletedCourse();

        $other = User::factory()->create(['status' => User::APPROVED]);

        Enrollment::create([
            'user_id' => $other->id,
            'course_id' => $course->id,
            'status' => Enrollment::APPROVED,
        ]);

        foreach ($lessons as $lesson) {
            LessonProgress::create([
                'user_id' => $other->id,
                'lesson_id' => $lesson->id,
                'watch_seconds' => 600,
                'completed_at' => now(),
            ]);
        }

        $this->artisan('certificates:issue')->assertSuccessful();

        $this->assertSame(2, Certificate::count());
    }

    public function test_the_issue_command_ignores_an_unknown_user(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();

        $this->artisan('certificates:issue', ['--user' => 'nobody@example.test'])
            ->assertSuccessful();

        $this->assertSame(0, Certificate::count());
    }

    public function test_the_certificate_pdf_prints_the_recipient_name(): void
    {
        Storage::fake('public');

        [$user, $course] = $this->seedCompletedCourse();

        $certificate = app(CertificateService::class)->issue($user, $course);

        $pdf = Storage::disk('public')->get($certificate->pdf_path);

        // The name has to be on the printed page, not only in the database.
        $text = $this->pdfText($pdf);

        $this->assertStringContainsString('Grace Hopper', $text);
        $this->assertStringContainsString('Forex Mastery', $text);
        $this->assertStringContainsString($certificate->certificate_number, $text);
    }

    /**
     * Extract the visible text of a PDF produced by dompdf.
     *
     * dompdf writes text-showing operands as UTF-16BE, so each ASCII
     * character is followed by a NUL byte, and the content streams are
     * Flate-compressed. Both have to be undone to read the text back.
     */
    private function pdfText(string $pdf): string
    {
        $text = '';

        if (preg_match_all('#stream\r?\n(.*?)\r?\nendstream#s', $pdf, $matches)) {
            foreach ($matches[1] as $raw) {
                $decoded = @gzuncompress($raw);

                if ($decoded === false) {
                    $decoded = $raw;
                }

                // Font programs are binary and carry no text operators.
                if (! str_contains($decoded, 'Tj') && ! str_contains($decoded, 'TJ')) {
                    continue;
                }

                if (preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)/s', $decoded, $strings)) {
                    foreach ($strings[1] as $string) {
                        $string = preg_replace('/\\\\([nrtbf()\\\\])/', ' ', $string);
                        $string = str_replace('\\\\', '\\', $string);

                        if (str_contains($string, "\0")) {
                            $string = (string) mb_convert_encoding($string, 'UTF-8', 'UTF-16BE');
                        }

                        $text .= $string.' ';
                    }
                }
            }
        }

        return preg_replace('/\s+/', ' ', $text);
    }
}
