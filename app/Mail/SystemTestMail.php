<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * A plain test message used by the System Status screen to confirm that
 * outgoing email actually works.
 */
class SystemTestMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function build(): self
    {
        return $this->subject('Trust Income Idea — test email')
            ->text('Trust Income Idea test message. If you received this, outgoing email is working.');
    }
}
