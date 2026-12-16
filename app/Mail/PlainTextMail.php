<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\HtmlString;

/**
 * Base class for the academy's plain-text transactional emails.
 *
 * Laravel's Mailable::text() normally expects a Blade view path. These mails
 * are short, generated notices with no layout of their own, so the body is
 * passed as an HtmlString — the mailer renders it verbatim as the text part.
 */
abstract class PlainTextMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * The subject line of the email.
     *
     * Named mailSubject() because Mailable::subject() is already the setter.
     */
    abstract public function mailSubject(): string;

    /**
     * The plain-text body of the email.
     */
    abstract protected function body(): string;

    public function build(): self
    {
        return $this->subject($this->mailSubject())
            ->text(new HtmlString($this->body()));
    }
}
