<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\TicketMessage;

/**
 * Notifies a student that the academy replied to their support ticket.
 */
class TicketReplied extends PlainTextMail
{
    /**
     * @param  string  $ticketUrl  Resolved by the caller: the body is rendered
     *                             when the job runs, so route() must not be
     *                             called from here.
     */
    public function __construct(
        public Ticket $ticket,
        public TicketMessage $reply,
        public string $ticketUrl
    ) {
    }

    public function mailSubject(): string
    {
        return 'Re: '.$this->ticket->subject;
    }

    protected function body(): string
    {
        return "Hi,\n\n"
            ."Our team replied to your support ticket #{$this->ticket->id}.\n\n"
            ."{$this->reply->body}\n\n"
            .$this->ticketUrl."\n\n"
            .setting('brand.name');
    }
}

