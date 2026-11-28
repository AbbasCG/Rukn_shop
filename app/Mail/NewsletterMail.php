<?php

namespace App\Mail;

use App\Mail\Concerns\SentInBackground;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * One newsletter for one subscriber, in their language (or the fallback),
 * with an unsubscribe link and one-click unsubscribe headers. A subscriber
 * of null means a test email to the admin.
 */
class NewsletterMail extends Mailable implements ShouldQueue
{
    use Queueable, SentInBackground, SerializesModels;

    public string $language;

    public function __construct(public Newsletter $newsletter, public ?NewsletterSubscriber $subscriber = null, ?string $locale = null)
    {
        $this->language = $newsletter->languageFor($subscriber?->locale ?? $locale ?? config('app.locale'));
        $this->locale($this->language);
    }

    public function unsubscribeUrl(): string
    {
        return $this->subscriber
            ? route('newsletter.unsubscribe', ['locale' => $this->language, 'token' => $this->subscriber->token])
            : route('home', ['locale' => $this->language]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('shop.contact_email'), config('app.name'))],
            subject: ($this->subscriber ? '' : '[TEST] ') . $this->newsletter->text('subject', $this->language)[0],
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->subscriber ? [
            'List-Unsubscribe' => '<' . $this->unsubscribeUrl() . '>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ] : []);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter.newsletter',
            text: 'emails.newsletter.newsletter-text',
            with: [
                'subject' => $this->newsletter->text('subject', $this->language)[0],
                'paragraphs' => preg_split("/\\R{2,}/", trim($this->newsletter->text('body', $this->language)[0])) ?: [],
                'products' => $this->newsletter->products(),
                'locale' => $this->language,
                'shopUrl' => route('products.index', ['locale' => $this->language]),
                'unsubscribeUrl' => $this->unsubscribeUrl(),
                'isRtl' => $this->language === 'ar',
            ],
        );
    }
}
