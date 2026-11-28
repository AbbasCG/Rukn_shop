<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Support\Newsletters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class NewsletterController extends Controller
{
    public function index()
    {
        return view('admin.newsletters.index', [
            'newsletters' => Newsletter::latest('id')->paginate(20),
            'active' => NewsletterSubscriber::active()->count(),
            'pending' => NewsletterSubscriber::whereNull('confirmed_at')->count(),
            'byLanguage' => NewsletterSubscriber::active()->selectRaw('locale, count(*) as total')->groupBy('locale')->pluck('total', 'locale'),
        ]);
    }

    public function create()
    {
        return view('admin.newsletters.edit', ['newsletter' => new Newsletter(), 'products' => $this->products()]);
    }

    public function store(Request $request)
    {
        $newsletter = Newsletter::create($this->validated($request) + ['status' => 'draft']);

        return redirect()->route('admin.newsletters.edit', $newsletter)->with('success', __('newsletter.admin.saved'));
    }

    public function edit(string $locale, Newsletter $newsletter)
    {
        return view('admin.newsletters.edit', ['newsletter' => $newsletter, 'products' => $this->products()]);
    }

    public function update(Request $request, string $locale, Newsletter $newsletter)
    {
        abort_unless($newsletter->isDraft(), 403);
        $newsletter->update($this->validated($request));

        return redirect()->route('admin.newsletters.edit', $newsletter)->with('success', __('newsletter.admin.saved'));
    }

    public function destroy(string $locale, Newsletter $newsletter)
    {
        abort_unless($newsletter->isDraft(), 403);
        $newsletter->delete();

        return redirect()->route('admin.newsletters.index')->with('success', __('newsletter.admin.deleted'));
    }

    /** A test copy to the admin, in every language that is filled in. */
    public function test(Request $request, string $locale, Newsletter $newsletter)
    {
        foreach (Newsletter::LANGUAGES as $language) {
            if (filled($newsletter->subject[$language] ?? null)) {
                Mail::to($request->user()->email)->queue(new NewsletterMail($newsletter, null, $language));
            }
        }

        return back()->with('success', __('newsletter.admin.test_sent', ['email' => $request->user()->email]));
    }

    public function send(string $locale, Newsletter $newsletter)
    {
        abort_unless($newsletter->isDraft(), 403);
        Newsletters::start($newsletter);

        return redirect()->route('admin.newsletters.index')->with('success', __('newsletter.admin.sending_started', [
            'count' => $newsletter->recipients,
            'per_hour' => (int) config('shop.newsletter.per_hour'),
        ]));
    }

    /** Active subscribers as CSV (e.g. to move to another mailing service). */
    public function export()
    {
        $rows = NewsletterSubscriber::active()->orderBy('id')->get(['email', 'locale', 'confirmed_at']);
        $csv = "email,language,confirmed_at\n" . $rows->map(fn ($s) => implode(',', [$s->email, $s->locale, $s->confirmed_at?->toDateTimeString()]))->implode("\n") . "\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rukn-newsletter-' . now()->toDateString() . '.csv"',
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'subject' => ['required', 'array'],
            'subject.nl' => ['nullable', 'string', 'max:150', 'required_without_all:subject.en,subject.ar'],
            'subject.en' => ['nullable', 'string', 'max:150'],
            'subject.ar' => ['nullable', 'string', 'max:150'],
            'body' => ['required', 'array'],
            'body.*' => ['nullable', 'string', 'max:10000'],
            'product_ids' => ['nullable', 'array', 'max:6'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ]);

        foreach (Newsletter::LANGUAGES as $language) {
            if (filled($data['subject'][$language] ?? null) && blank($data['body'][$language] ?? null)) {
                throw \Illuminate\Validation\ValidationException::withMessages(["body.{$language}" => __('newsletter.admin.body_required')]);
            }
        }

        return [
            'subject' => array_map(fn ($v) => trim((string) $v), array_intersect_key($data['subject'], array_flip(Newsletter::LANGUAGES))),
            'body' => array_map(fn ($v) => trim((string) $v), array_intersect_key($data['body'], array_flip(Newsletter::LANGUAGES))),
            'product_ids' => array_values(array_unique(array_map('intval', $data['product_ids'] ?? []))),
        ];
    }

    private function products()
    {
        return Product::where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }
}
