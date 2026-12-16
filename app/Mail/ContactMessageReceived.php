<?php

namespace App\Mail;

use App\Models\ContactMessage;

/**
 * Notifies the academy admin of a public contact-form submission.
 */
class ContactMessageReceived extends PlainTextMail
{
    public function __construct(public ContactMessage $contactMessage)
    {
    }

    public function mailSubject(): string
    {
        return 'Contact: '.($this->contactMessage->subject ?: 'Website message');
    }

    protected function body(): string
    {
        return "New contact message\n\n"
            ."Name: {$this->contactMessage->name}\n"
            ."Email: {$this->contactMessage->email}\n\n"
            ."{$this->contactMessage->message}";
    }
}

