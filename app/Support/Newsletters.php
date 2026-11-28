<?php

namespace App\Support;

use App\Mail\NewsletterConfirm;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * The newsletter: sign-ups (double opt-in), the profile checkbox,
 * unsubscribing, and sending in batches (shared hosting limits how many
 * emails may go out per hour).
 */
class Newsletters
{
    /** Footer sign-up. The answer never reveals whether the address is known. */
    public static function subscribe(string $email, string $locale, ?User $user = null): void
    {
        $email = Str::lower(trim($email));

        // Their own address while logged in: no confirmation email needed.
        if ($user && Str::lower($user->email) === $email) {
            self::syncFromAccount($user->forceFill(['newsletter_opt_in' => true]));
            $user->saveQuietly();

            return;
        }

        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);
        if ($subscriber->exists && $subscriber->isActive()) {
            return;
        }
        // At most one confirmation email per address every 10 minutes.
        if ($subscriber->exists && $subscriber->confirmed_at === null && $subscriber->updated_at?->gt(now()->subMinutes(10))) {
            return;
        }

        $subscriber->fill(['locale' => $locale, 'confirmed_at' => null, 'unsubscribed_at' => null]);
        $subscriber->touch();   // saves, and marks when the last confirmation was sent

        try {
            Mail::to($email)->queue(new NewsletterConfirm($subscriber));
        } catch (\Throwable $e) {
            Log::error('Newsletter confirmation email could not be queued.', ['error' => $e->getMessage()]);
        }
    }

    public static function confirm(NewsletterSubscriber $subscriber): void
    {
        if ($subscriber->confirmed_at === null || $subscriber->unsubscribed_at !== null) {
            $subscriber->forceFill(['confirmed_at' => now(), 'unsubscribed_at' => null])->save();
        }

        // Signed up with the address of an account: tick its checkbox too.
        $user = User::whereRaw('lower(email) = ?', [$subscriber->email])->first();
        if ($user) {
            $user->forceFill(['newsletter_opt_in' => true])->saveQuietly();
            $subscriber->forceFill(['user_id' => $user->id])->save();
        }
    }

    public static function unsubscribe(NewsletterSubscriber $subscriber): void
    {
        $subscriber->forceFill(['unsubscribed_at' => $subscriber->unsubscribed_at ?? now()])->save();

        User::where('id', $subscriber->user_id)->orWhereRaw('lower(email) = ?', [$subscriber->email])
            ->get()->each(fn (User $user) => $user->forceFill(['newsletter_opt_in' => false])->saveQuietly());
    }

    /** The profile checkbox decides (the customer is logged in: no confirmation email). */
    public static function syncFromAccount(User $user): void
    {
        $email = Str::lower(trim($user->email));
        $subscriber = NewsletterSubscriber::where('user_id', $user->id)->first()
            ?? NewsletterSubscriber::firstOrNew(['email' => $email]);

        if ($user->newsletter_opt_in) {
            // Another sign-up may already use the (new) address: keep one row.
            if ($subscriber->email !== $email) {
                NewsletterSubscriber::where('email', $email)->whereKeyNot($subscriber->id)->delete();
            }
            $subscriber->fill([
                'email' => $email,
                'locale' => $user->locale ?? app()->getLocale(),
                'user_id' => $user->id,
                'confirmed_at' => $subscriber->confirmed_at ?? now(),
                'unsubscribed_at' => null,
            ])->save();
        } elseif ($subscriber->exists && $subscriber->unsubscribed_at === null) {
            $subscriber->forceFill(['unsubscribed_at' => now()])->save();
        }
    }

    // ---- Sending ----

    /** Emails per batch: the hourly limit spread over 12 runs (every 5 minutes). */
    public static function batchSize(): int
    {
        return max(1, (int) ceil((int) config('shop.newsletter.per_hour', 100) / 12));
    }

    public static function start(Newsletter $newsletter): void
    {
        $newsletter->forceFill([
            'status' => 'sending',
            'recipients' => NewsletterSubscriber::active()->count(),
            'started_at' => now(),
        ])->save();
    }

    /** Send the next batch of every newsletter that is going out. */
    public static function sendBatches(): int
    {
        $queued = 0;

        Newsletter::where('status', 'sending')->orderBy('id')->each(function (Newsletter $newsletter) use (&$queued) {
            $subscribers = NewsletterSubscriber::active()
                ->whereNotIn('id', DB::table('newsletter_deliveries')->where('newsletter_id', $newsletter->id)->select('newsletter_subscriber_id'))
                ->orderBy('id')
                ->limit(self::batchSize())
                ->get();

            foreach ($subscribers as $subscriber) {
                // Recorded first: a retry never sends the same newsletter twice.
                DB::table('newsletter_deliveries')->insertOrIgnore([
                    'newsletter_id' => $newsletter->id,
                    'newsletter_subscriber_id' => $subscriber->id,
                    'created_at' => now(),
                ]);
                try {
                    Mail::to($subscriber->email)->queue(new NewsletterMail($newsletter, $subscriber));
                    $queued++;
                } catch (\Throwable $e) {
                    Log::error('Newsletter email could not be queued.', ['newsletter_id' => $newsletter->id, 'error' => $e->getMessage()]);
                }
            }

            $sent = DB::table('newsletter_deliveries')->where('newsletter_id', $newsletter->id)->count();
            $done = $subscribers->count() < self::batchSize();
            $newsletter->forceFill([
                'sent_count' => $sent,
                'status' => $done ? 'sent' : 'sending',
                'finished_at' => $done ? now() : null,
            ])->save();
        });

        return $queued;
    }
}
