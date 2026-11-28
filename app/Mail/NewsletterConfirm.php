<?php

namespace App\Mail;

use App\Mail\Concerns\SentInBackground;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** "Confirm your newsletter subscription" (double opt-in). */
class NewsletterConfirm extends Mailable implements ShouldQueue
{
    use Queueable, SentInBackground, SerializesModels;

    public function __construct(public NewsletterSubscriber $subscriber)
    {
        $this->locale($subscriber->locale ?: config('app.locale'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('newsletter.confirm_email.subject', [], $this->locale));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter.confirm',
            text: 'emails.newsletter.confirm-text',
            with: [
                'confirmUrl' => route('newsletter.confirm', ['locale' => $this->locale, 'token' => $this->subscriber->token]),
                'isRtl' => $this->locale === 'ar',
            ],
        );
    }
}
