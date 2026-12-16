<?php

namespace App\Mail;

use App\Models\User;

/**
 * Notifies the academy admin that a new registration is waiting for approval.
 */
class SignupReceived extends PlainTextMail
{
    /**
     * @param  string  $adminUrl  Resolved by the caller: the body is rendered
     *                            when the job runs, so route() must not be
     *                            called from here.
     */
    public function __construct(
        public User $user,
        public string $adminUrl
    ) {
    }

    public function mailSubject(): string
    {
        return 'New signup awaiting approval';
    }

    protected function body(): string
    {
        return "New signup awaiting approval\n\n"
            ."Name: {$this->user->name}\n"
            ."Email: {$this->user->email}\n"
            ."Phone: {$this->user->phone}\n\n"
            .'Approve in the admin panel: '.$this->adminUrl;
    }
}

