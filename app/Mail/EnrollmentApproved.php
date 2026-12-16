<?php

namespace App\Mail;

use App\Models\Enrollment;

/**
 * Tells a student their course enrollment (and access) was approved.
 */
class EnrollmentApproved extends PlainTextMail
{
    /**
     * @param  string  $dashboardUrl  Resolved by the caller: the body is
     *                                rendered when the job runs, so route()
     *                                must not be called from here.
     */
    public function __construct(
        public Enrollment $enrollment,
        public string $dashboardUrl
    ) {
    }

    public function mailSubject(): string
    {
        return 'Course access approved';
    }

    protected function body(): string
    {
        $user = $this->enrollment->user;
        $course = $this->enrollment->course;

        return "Hi {$user->name},\n\n"
            ."Your enrollment in \"{$course->title}\" has been approved. "
            ."It is now in your My Courses.\n\n"
            .$this->dashboardUrl;
    }
}

