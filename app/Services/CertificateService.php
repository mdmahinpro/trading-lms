<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use RuntimeException;

/**
 * Issues course completion certificates.
 *
 * A certificate is only issued when every lesson of the course is completed
 * for an approved enrolment. The PDF is rendered with dompdf and stored on
 * the public disk, and the certificate number is what a third party checks on
 * the public verification page.
 */
class CertificateService
{
    /** The disk the generated PDFs are written to. */
    public const DISK = 'public';

    /**
     * The lessons of a course, in curriculum order.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\Lesson>
     */
    public function courseLessons(Course $course): Collection
    {
        return $course->modules->flatMap->lessons->sortBy(fn ($lesson) => $lesson->position)->values();
    }

    /**
     * Has the user completed every lesson of the course?
     */
    public function hasCompleted(User $user, Course $course): bool
    {
        $lessons = $this->courseLessons($course);

        if ($lessons->isEmpty()) {
            return false;
        }

        $completed = LessonProgress::where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->count();

        return $completed === $lessons->count();
    }

    /**
     * The approved enrolment for this user and course, if there is one.
     */
    public function approvedEnrollment(User $user, Course $course): ?Enrollment
    {
        return $user->enrollments()
            ->where('course_id', $course->id)
            ->where('status', Enrollment::APPROVED)
            ->first();
    }

    /**
     * The certificate for this user and course, if one was issued.
     */
    public function find(User $user, Course $course): ?Certificate
    {
        return Certificate::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();
    }

    /**
     * Issue a certificate.
     *
     * Issuing is idempotent: if a certificate already exists it is returned
     * rather than a second one being created.
     *
     * @throws RuntimeException when the course has not been completed.
     */
    public function issue(User $user, Course $course, ?Enrollment $enrollment = null): Certificate
    {
        if ($existing = $this->find($user, $course)) {
            return $existing;
        }

        if (! $this->hasCompleted($user, $course)) {
            throw new RuntimeException('The course has not been completed yet.');
        }

        $enrollment ??= $this->approvedEnrollment($user, $course);

        $certificate = Certificate::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'enrollment_id' => $enrollment?->id,
            'certificate_number' => $this->generateNumber(),
            'recipient_name' => $user->name,
            'course_title' => $course->title,
            'issued_at' => now(),
        ]);

        $this->renderPdf($certificate);

        return $certificate->fresh();
    }

    /**
     * Generate an unused certificate number.
     */
    private function generateNumber(): string
    {
        $prefix = 'TII-'.now()->year.'-';

        do {
            $number = $prefix.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Certificate::where('certificate_number', $number)->exists());

        return $number;
    }

    /**
     * Render the certificate PDF and store it on the public disk.
     */
    public function renderPdf(Certificate $certificate): void
    {
        $html = View::make('certificates.pdf', [
            'certificate' => $certificate,
            'brandName' => setting('brand.name', 'Trust Income Idea'),
            'brandTagline' => setting('brand.tagline', 'Professional Forex & Income Education'),
            'logo' => $this->logoDataUri(),
            'verificationUrl' => $certificate->verificationUrl(),
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('a4', 'landscape');
        $dompdf->render();

        $path = 'certificates/'.$certificate->certificate_number.'.pdf';

        Storage::disk(self::DISK)->put($path, $dompdf->output());

        $certificate->update(['pdf_path' => $path]);
    }

    /**
     * The brand logo as a data URI, so dompdf can embed it without needing
     * remote access.
     *
     * The certificate is printed on cream paper, so the dark-background
     * wordmark (logo.svg) would be unreadable. A mark-only asset is preferred;
     * the wordmark is rendered as styled text instead.
     */
    private function logoDataUri(): ?string
    {
        $setting = setting('brand.logo');

        if (! $setting) {
            return null;
        }

        $relative = ltrim(parse_url($setting, PHP_URL_PATH) ?: $setting, '/');

        // Try the mark-only variants first, then the configured logo.
        $candidates = [
            'images/brand/logo-mark.svg',
            'images/brand/logo-mark.png',
            $relative,
        ];

        foreach ($candidates as $candidate) {
            $data = $this->imageDataUri($candidate);

            if ($data !== null) {
                return $data;
            }
        }

        return null;
    }

    /**
     * Read a brand image from disk and return it as a data URI, or null when
     * the file is missing.
     */
    private function imageDataUri(string $relative): ?string
    {
        $relative = ltrim($relative, '/');

        foreach ([
            Storage::disk(self::DISK)->path($relative),
            public_path($relative),
        ] as $path) {
            if (is_file($path)) {
                $contents = (string) file_get_contents($path);
                $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                    'png' => 'image/png',
                    'jpg', 'jpeg' => 'image/jpeg',
                    'gif' => 'image/gif',
                    'svg' => 'image/svg+xml',
                    default => 'application/octet-stream',
                };

                return 'data:'.$mime.';base64,'.base64_encode($contents);
            }
        }

        return null;
    }

    /**
     * Look up a certificate by its public number for the verification page.
     */
    public function verify(string $number): ?Certificate
    {
        return Certificate::where('certificate_number', trim($number))
            ->with(['user', 'course'])
            ->first();
    }

    /**
     * Issue certificates for every student who finished a course but has no
     * certificate yet.
     *
     * @param  string|null  $userEmail  Restrict the run to a single student.
     * @return array{issued: int, skipped: int, errors: array<int, string>}
     */
    public function issueOutstanding(?string $userEmail = null): array
    {
        $issued = 0;
        $skipped = 0;
        $errors = [];

        $courses = Course::whereIn('status', ['published', 'coming_soon'])->get();

        foreach ($courses as $course) {
            $lessons = $this->courseLessons($course);

            if ($lessons->isEmpty()) {
                continue;
            }

            $lessonIds = $lessons->pluck('id');

            // Find the students who completed every lesson of this course.
            $studentIds = LessonProgress::whereNotNull('completed_at')
                ->whereIn('lesson_id', $lessonIds)
                ->select('user_id')
                ->groupBy('user_id')
                ->havingRaw('COUNT(DISTINCT lesson_id) = ?', [$lessonIds->count()])
                ->pluck('user_id');

            foreach ($studentIds as $studentId) {
                $user = User::find($studentId);

                if (! $user) {
                    continue;
                }

                if ($userEmail !== null && ! $this->matchesEmail($user, $userEmail)) {
                    continue;
                }

                if (! $this->approvedEnrollment($user, $course)) {
                    $skipped++;

                    continue;
                }

                if ($this->find($user, $course)) {
                    $skipped++;

                    continue;
                }

                try {
                    $this->issue($user, $course);
                    $issued++;
                } catch (\Throwable $e) {
                    $errors[] = "{$user->email} / {$course->title}: ".$e->getMessage();
                    Log::warning('Certificate issue failed', ['error' => $e->getMessage()]);
                }
            }
        }

        return ['issued' => $issued, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * Match a user by email, tolerating a leading "@" and surrounding spaces.
     */
    private function matchesEmail(User $user, string $email): bool
    {
        $needle = strtolower(ltrim(trim($email), '@'));

        if ($needle === '') {
            return false;
        }

        return strtolower((string) $user->email) === $needle;
    }
}
