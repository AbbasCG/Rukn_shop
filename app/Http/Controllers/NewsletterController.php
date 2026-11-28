<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use App\Support\Newsletters;
use Illuminate\Http\Request;

/**
 * Newsletter sign-up (footer), confirmation and unsubscribe links.
 */
class NewsletterController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validateWithBag('newsletter', [
            'email' => ['required', 'email', 'max:255'],
            'website' => ['nullable', 'max:0'],   // honeypot: people leave it empty
        ]);

        Newsletters::subscribe($data['email'], app()->getLocale(), $request->user());

        $mine = $request->user() && strtolower($request->user()->email) === strtolower(trim($data['email']));

        return back()->with('success', $mine ? __('newsletter.subscribed') : __('newsletter.check_email'));
    }

    public function confirm(string $locale, string $token)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        Newsletters::confirm($subscriber);

        return view('newsletter.message', ['title' => __('newsletter.confirmed_title'), 'text' => __('newsletter.confirmed_text')]);
    }

    public function showUnsubscribe(Request $request, string $locale, string $token)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();

        return view('newsletter.unsubscribe', ['done' => ! $subscriber->isActive(), 'action' => $request->url()]);
    }

    public function unsubscribe(string $locale, string $token)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        Newsletters::unsubscribe($subscriber);

        return view('newsletter.unsubscribe', ['done' => true, 'action' => null]);
    }
}
