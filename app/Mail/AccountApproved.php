<?php

namespace App\Mail;

use App\Models\User;

/**
 * Tells a student their registration was approved and they can now log in.
 */
class AccountApproved extends PlainTextMail
{
    /**
     * @param  string  $loginUrl  Resolved by the caller: the body is rendered
     *                            when the job runs, so route() must not be
     *                            called from here.
     */
    public function __construct(
        public User $user,
        public string $loginUrl
    ) {
    }

    public function mailSubject(): string
    {
        return 'Your account has been approved';
    }

    protected function body(): string
    {
        return "Hi {$this->user->name},\n\n"
            ."Great news — your account has been approved! "
            ."You can now log in and enroll in courses.\n\n"
            .$this->loginUrl."\n\n"
            .setting('brand.name');
    }
}

