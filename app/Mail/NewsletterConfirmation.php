<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class NewsletterConfirmation extends Mailable
{
    public function __construct(public string $language, public string $confirmationUrl, public string $unsubscribeUrl)
    {
        $this->locale($language);
    }

    public function build(): self
    {
        return $this->subject(__('newsletter.mail_subject'))
            ->view('mail.newsletter-confirmation')
            ->text('mail.newsletter-confirmation-text');
    }
}
