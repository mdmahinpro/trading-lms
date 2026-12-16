<?php

namespace App\Mail;

use App\Models\Ticket;

/**
 * Notifies the academy admin that a support ticket has new activity.
 */
class TicketActivity extends PlainTextMail
{
    /**
     * @param  string  $ticketUrl  Resolved by the caller: the body is rendered
     *                             when the job runs, so route() must not be
     *                             called from here.
     */
    public function __construct(
        public Ticket $ticket,
        public string $ticketUrl
    ) {
    }

    public function mailSubject(): string
    {
        return 'Support ticket #'.$this->ticket->id;
    }

    protected function body(): string
    {
        return "New support activity — ticket #{$this->ticket->id}\n\n"
            ."{$this->ticket->subject}\n"
            .$this->ticketUrl;
    }
}

