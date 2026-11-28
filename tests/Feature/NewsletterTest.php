<?php

namespace Tests\Feature;

use App\Mail\NewsletterConfirm;
use App\Mail\NewsletterMail;
use App\Models\Category;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\User;
use App\Support\Newsletters;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->admin = User::factory()->create(['role' => 'admin', 'email' => 'owner@example.com']);
    }

    private function subscriber(string $email, string $locale = 'nl'): NewsletterSubscriber
    {
        return NewsletterSubscriber::create(['email' => $email, 'locale' => $locale, 'confirmed_at' => now()]);
    }

    private function newsletter(array $attributes = []): Newsletter
    {
        return Newsletter::create($attributes + [
            'subject' => ['nl' => 'Nieuwe collectie', 'en' => 'New collection', 'ar' => ''],
            'body' => ['nl' => "Hallo!\n\nDe nieuwe abaya's zijn er.", 'en' => 'Hello! The new abayas are here.', 'ar' => ''],
            'status' => 'draft',
        ]);
    }

    // ---- Signing up ----

    public function test_footer_sign_up_needs_email_confirmation(): void
    {
        $this->get('/nl')->assertSee('Nieuwsbrief')->assertSee('name="website"', false);

        $this->from('/nl')->post('/nl/newsletter', ['email' => 'Fatima@Example.com'])
            ->assertRedirect('/nl')->assertSessionHas('success', 'Bijna klaar: kijk in je e-mail en klik op de link om te bevestigen.');

        $subscriber = NewsletterSubscriber::sole();
        $this->assertSame('fatima@example.com', $subscriber->email);
        $this->assertSame('nl', $subscriber->locale);
        $this->assertFalse($subscriber->isActive());
        Mail::assertQueued(NewsletterConfirm::class, function (NewsletterConfirm $mail) use ($subscriber) {
            $mail->assertSeeInHtml(route('newsletter.confirm', ['locale' => 'nl', 'token' => $subscriber->token]));

            return $mail->hasTo('fatima@example.com');
        });

        $this->get(route('newsletter.confirm', ['locale' => 'nl', 'token' => $subscriber->token]))->assertOk()->assertSee('Aanmelding bevestigd');
        $this->assertTrue($subscriber->fresh()->isActive());
    }

    public function test_the_answer_never_reveals_a_known_address_and_bots_are_stopped(): void
    {
        $this->subscriber('known@example.com');

        $this->post('/en/newsletter', ['email' => 'known@example.com'])->assertSessionHas('success', 'Almost done: check your email and click the link to confirm.');
        Mail::assertNothingQueued();                                       // already subscribed: nothing sent

        $this->post('/en/newsletter', ['email' => 'bot@example.com', 'website' => 'spam'])->assertSessionHasErrors('website', null, 'newsletter');
        $this->assertNull(NewsletterSubscriber::where('email', 'bot@example.com')->first());

        // A repeated sign-up does not flood the inbox.
        $this->post('/en/newsletter', ['email' => 'new@example.com']);
        $this->post('/en/newsletter', ['email' => 'new@example.com']);
        Mail::assertQueued(NewsletterConfirm::class, 1);
    }

    public function test_logged_in_with_own_address_is_subscribed_at_once(): void
    {
        $user = User::factory()->create(['email' => 'mariam@example.com']);

        $this->actingAs($user)->post('/en/newsletter', ['email' => 'mariam@example.com'])->assertSessionHas('success', 'You are subscribed to the newsletter.');

        Mail::assertNothingQueued();
        $this->assertTrue(NewsletterSubscriber::sole()->isActive());
        $this->assertTrue($user->fresh()->newsletter_opt_in);
    }

    public function test_profile_checkbox_subscribes_and_unsubscribes(): void
    {
        $user = User::factory()->create(['email' => 'f@example.com']);
        $this->actingAs($user);

        $this->patch('/en/profile', ['name' => 'F', 'email' => 'f@example.com', 'newsletter_opt_in' => '1']);
        $this->assertTrue(NewsletterSubscriber::sole()->isActive());

        $this->patch('/en/profile', ['name' => 'F', 'email' => 'f@example.com']);
        $this->assertFalse(NewsletterSubscriber::sole()->isActive());
    }

    public function test_unsubscribe_link_and_one_click(): void
    {
        $user = User::factory()->create(['email' => 'f@example.com', 'newsletter_opt_in' => true]);
        $subscriber = $this->subscriber('f@example.com');
        $url = route('newsletter.unsubscribe', ['locale' => 'en', 'token' => $subscriber->token]);

        $this->get($url)->assertOk()->assertSee('Do you want to unsubscribe');
        $this->assertTrue($subscriber->fresh()->isActive());               // GET changes nothing

        $this->post($url)->assertOk()->assertSee('You are unsubscribed');   // no CSRF token needed
        $this->assertFalse($subscriber->fresh()->isActive());
        $this->assertFalse($user->fresh()->newsletter_opt_in);

        $this->get('/en/newsletter/unsubscribe/' . str_repeat('x', 40))->assertNotFound();
    }

    // ---- Sending ----

    public function test_sending_goes_in_batches_once_per_subscriber_in_their_language(): void
    {
        config(['shop.newsletter.per_hour' => 24]);                        // 2 per batch
        $this->subscriber('a@example.com', 'nl');
        $this->subscriber('b@example.com', 'en');
        $this->subscriber('c@example.com', 'ar');                           // no Arabic text: falls back to Dutch
        NewsletterSubscriber::create(['email' => 'pending@example.com', 'locale' => 'nl']);   // never confirmed
        $newsletter = $this->newsletter();

        $this->actingAs($this->admin)->post("/en/admin/newsletters/{$newsletter->id}/send")->assertRedirect();
        $this->assertSame('sending', $newsletter->fresh()->status);
        $this->assertSame(3, $newsletter->fresh()->recipients);

        $this->artisan('newsletter:send-batch');
        Mail::assertQueued(NewsletterMail::class, 2);
        $this->assertSame('sending', $newsletter->fresh()->status);

        $this->artisan('newsletter:send-batch');
        Mail::assertQueued(NewsletterMail::class, 3);
        $this->assertSame('sent', $newsletter->fresh()->status);
        $this->assertSame(3, $newsletter->fresh()->sent_count);

        $this->artisan('newsletter:send-batch');
        Mail::assertQueued(NewsletterMail::class, 3);                     // never twice
        Mail::assertNotQueued(NewsletterMail::class, fn ($m) => $m->hasTo('pending@example.com'));

        Mail::assertQueued(NewsletterMail::class, fn (NewsletterMail $m) => $m->hasTo('b@example.com') && $m->envelope()->subject === 'New collection');
        Mail::assertQueued(NewsletterMail::class, fn (NewsletterMail $m) => $m->hasTo('c@example.com') && $m->envelope()->subject === 'Nieuwe collectie');
    }

    public function test_the_email_has_text_products_and_unsubscribe(): void
    {
        $product = Product::factory()->for(Category::factory())->create(['name' => 'Black Abaya', 'price' => 80, 'is_active' => true, 'image_url' => 'https://cdn.example.com/a.jpg']);
        $newsletter = $this->newsletter(['product_ids' => [$product->id]]);
        $subscriber = $this->subscriber('a@example.com');

        $mail = new NewsletterMail($newsletter, $subscriber);
        $mail->assertSeeInHtml('Nieuwe collectie')->assertSeeInHtml("De nieuwe abaya's zijn er.")
            ->assertSeeInHtml('Black Abaya')->assertSeeInHtml('https://cdn.example.com/a.jpg')
            ->assertSeeInHtml(route('newsletter.unsubscribe', ['locale' => 'nl', 'token' => $subscriber->token]))
            ->assertSeeInText('Afmelden');
        $this->assertStringContainsString('/nl/newsletter/unsubscribe/', $mail->headers()->text['List-Unsubscribe']);
    }

    // ---- Admin ----

    public function test_admin_writes_tests_and_cannot_edit_after_sending(): void
    {
        $this->actingAs($this->admin);
        $this->get('/en/admin/newsletters')->assertOk()->assertSee('Newsletter')->assertSee('Subscribers');

        $this->post('/en/admin/newsletters', [
            'subject' => ['nl' => 'Ramadan', 'en' => '', 'ar' => 'رمضان'],
            'body' => ['nl' => 'Tekst', 'en' => '', 'ar' => 'نص'],
        ])->assertRedirect();
        $newsletter = Newsletter::sole();
        $this->assertSame('رمضان', $newsletter->subject['ar']);

        $this->post('/en/admin/newsletters', ['subject' => ['nl' => 'Zonder tekst'], 'body' => ['nl' => '']])->assertSessionHasErrors('body.nl');
        $this->post('/en/admin/newsletters', ['subject' => ['nl' => ''], 'body' => ['nl' => 'x']])->assertSessionHasErrors('subject.nl');

        $this->post("/en/admin/newsletters/{$newsletter->id}/test")->assertSessionHas('success');
        Mail::assertQueued(NewsletterMail::class, 2);                     // Dutch and Arabic
        Mail::assertQueued(NewsletterMail::class, fn ($m) => $m->hasTo('owner@example.com') && str_starts_with($m->envelope()->subject, '[TEST]'));

        $this->post("/en/admin/newsletters/{$newsletter->id}/send");
        $this->put("/en/admin/newsletters/{$newsletter->id}", ['subject' => ['nl' => 'x'], 'body' => ['nl' => 'y']])->assertForbidden();
        $this->post("/en/admin/newsletters/{$newsletter->id}/send")->assertForbidden();
    }

    public function test_export_and_access(): void
    {
        $this->subscriber('a@example.com');
        $this->actingAs($this->admin)->get('/en/admin/newsletters/subscribers.csv')->assertOk()->assertSee('a@example.com');
        $this->actingAs(User::factory()->create())->get('/en/admin/newsletters')->assertForbidden();
    }

    public function test_existing_profile_opt_ins_and_cleanup(): void
    {
        // Pruning: unconfirmed and unsubscribed rows go after 30 days.
        NewsletterSubscriber::create(['email' => 'old@example.com', 'locale' => 'nl']);
        $gone = $this->subscriber('gone@example.com');
        Newsletters::unsubscribe($gone);
        $this->subscriber('stays@example.com');

        $this->travel(31)->days();
        $this->artisan('model:prune', ['--model' => [NewsletterSubscriber::class]]);
        $this->assertSame(['stays@example.com'], NewsletterSubscriber::pluck('email')->all());
    }

    public function test_privacy_policy(): void
    {
        $this->get('/en/privacy-policy')->assertSee('When you sign up for the newsletter')->assertSee('We only send a newsletter if you sign up');
    }
}
