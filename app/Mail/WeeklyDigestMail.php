<?php

namespace App\Mail;

use App\Mail\Concerns\SentInBackground;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/**
 * Monday email to the shop staff (shop.order_notifications.emails): last
 * week's numbers, and an AI summary with suggestions when AI is on.
 *
 * @param  array  $facts  WeeklyDigest::build()
 * @param  array{headline: string, summary: string, suggestions: list<string>}|null  $ai
 */
class WeeklyDigestMail extends Mailable implements ShouldQueue
{
    use Queueable, SentInBackground, SerializesModels;

    public function __construct(public array $facts, public ?array $ai = null)
    {
        $this->locale(config('shop.order_notifications.locale') ?: config('app.locale'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('email.digest.subject', [
            'week' => $this->weekLabel(),
            'revenue' => $this->withLocale($this->locale, fn () => money($this->facts['sales']['revenue'])),
            'orders' => $this->facts['sales']['orders'],
        ], $this->locale));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.digest.weekly',
            text: 'emails.digest.weekly-text',
            with: [
                'f' => $this->facts,
                'ai' => $this->ai,
                'week' => $this->weekLabel(),
                'isRtl' => $this->locale === 'ar',
                'links' => [
                    'reports' => route('admin.reports.index', ['locale' => $this->locale]),
                    'products' => route('admin.products.index', ['locale' => $this->locale, 'stock' => 'low']),
                    'reviews' => route('admin.reviews.index', ['locale' => $this->locale]),
                    'messages' => route('admin.messages.index', ['locale' => $this->locale]),
                    'issues' => route('admin.issue-reports.index', ['locale' => $this->locale]),
                ],
            ],
        );
    }

    private function weekLabel(): string
    {
        $from = Carbon::parse($this->facts['from'])->locale($this->locale);
        $to = Carbon::parse($this->facts['to'])->locale($this->locale);

        return $from->isoFormat('D MMM') . ' – ' . $to->isoFormat('D MMM YYYY');
    }
}
