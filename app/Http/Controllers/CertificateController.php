<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Course completion certificates.
 *
 * The student-facing actions live behind the auth and approved middleware in
 * routes/app.php. The verification page is public on purpose: an employer or
 * a trading partner needs to be able to check a certificate without an
 * account.
 */
class CertificateController extends Controller
{
    public function __construct(private readonly CertificateService $certificates)
    {
    }

    /**
     * The student's certificate list.
     */
    public function index(Request $request)
    {
        $issued = Certificate::where('user_id', $request->user()->id)
            ->with('course')
            ->latest('issued_at')
            ->get();

        // The courses the student has finished but has no certificate for.
        $eligible = [];

        foreach ($request->user()->approvedEnrollments()->with('course')->get() as $enrollment) {
            $course = $enrollment->course;

            if (! $course || $this->certificates->find($request->user(), $course)) {
                continue;
            }

            if ($this->certificates->hasCompleted($request->user(), $course)) {
                $eligible[] = $course;
            }
        }

        return view('app.certificates.index', [
            'issued' => $issued,
            'eligible' => $eligible,
        ]);
    }

    /**
     * Issue a certificate for a completed course.
     */
    public function store(Request $request, Course $course)
    {
        $user = $request->user();

        if (! $this->certificates->approvedEnrollment($user, $course)) {
            abort(403, 'You are not enrolled in this course.');
        }

        try {
            $certificate = $this->certificates->issue($user, $course);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Certificate '.$certificate->certificate_number.' issued.');
    }

    /**
     * Download the certificate PDF.
     */
    public function download(Request $request, Certificate $certificate): StreamedResponse
    {
        $this->authorizeCertificate($request, $certificate);

        if (! $certificate->pdf_path || ! Storage::disk(CertificateService::DISK)->exists($certificate->pdf_path)) {
            abort(404, 'The certificate file is not available.');
        }

        $filename = 'certificate-'.$certificate->certificate_number.'.pdf';

        return Storage::disk(CertificateService::DISK)->download($certificate->pdf_path, $filename);
    }

    /**
     * The public verification page.
     *
     * It shows whether a certificate number is valid, who it was issued to
     * and for which course. It deliberately does not expose the student's
     * email or any other personal data.
     *
     * The number can arrive either in the URL path or as a query parameter,
     * because the lookup form submits with GET.
     */
    public function verify(Request $request, ?string $number = null)
    {
        $number = $number ?: (string) $request->query('number', '');
        $number = trim($number);

        $certificate = $number !== '' ? $this->certificates->verify($number) : null;

        return view('certificates.verify', [
            'certificate' => $certificate,
            'number' => $number,
        ]);
    }

    /**
     * Only the owner of a certificate, or an admin, may download it.
     */
    private function authorizeCertificate(Request $request, Certificate $certificate): void
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if ($user->id !== $certificate->user_id && ! $user->is_admin) {
            abort(403, 'This certificate belongs to another student.');
        }
    }
}
