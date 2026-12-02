<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Support\Ai\Ai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeAi;
use Tests\TestCase;

/** AI that works in the background: reviews, messages, problem reports. */
class AiBackOfficeTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $abaya;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.daily_limit' => 60, 'shop.contact_email' => 'info@rukn.nl']);
        $this->owner = User::factory()->create(['role' => 'admin']);
        $this->abaya = Product::factory()->for(Category::factory()->create())->create(['name' => 'Black Abaya', 'slug' => 'black-abaya', 'is_active' => true, 'stock' => 5]);
    }

    private function fake(array $answers): FakeAi
    {
        $fake = new FakeAi($answers);
        $this->app->instance(Ai::class, $fake);

        return $fake;
    }

    private function order(): Order
    {
        $order = Order::create([
            'status' => 'delivered', 'payment_status' => 'open', 'payment_method' => 'cod', 'locale' => 'nl',
            'name' => 'Fatima El Amrani', 'email' => 'fatima@example.com', 'phone' => '0612345678',
            'address_line1' => 'Teststraat 1', 'postal_code' => '1234AB', 'city' => 'Amsterdam', 'country' => 'NL',
            'subtotal' => 49, 'shipping_cost' => 0, 'total' => 49, 'delivered_at' => now(),
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $this->abaya->id, 'product_name' => 'Black Abaya', 'quantity' => 1, 'price' => 49]);

        return $order;
    }

    private static function threeLanguages(string $prefix): array
    {
        return ['nl' => "$prefix nl", 'en' => "$prefix en", 'ar' => "$prefix ar"];
    }

    // ---- Reviews ----

    public function test_a_new_review_is_checked_and_the_flag_shows_in_the_admin(): void
    {
        $fake = $this->fake(['review_check' => ['flag' => 'personal_data', 'reason' => self::threeLanguages('Phone number')]]);
        $order = $this->order();

        $this->post(route('reviews.store', ['locale' => 'en', 'order' => $order->id, 'token' => $order->access_token]), [
            'product_id' => $this->abaya->id, 'rating' => 5, 'comment' => 'Lovely, call me on 0612345678', 'author_name' => 'Fatima',
        ])->assertRedirect();

        $review = Review::sole();
        $this->assertSame('personal_data', $review->ai_flag);
        $this->assertStringContainsString('0612345678', $fake->prompt('review_check'));

        $this->actingAs($this->owner)->get(route('admin.reviews.index', ['locale' => 'en']))
            ->assertOk()->assertSee('Contains personal data')->assertSee('Phone number en');
    }

    public function test_reviews_are_not_checked_when_switched_off_or_empty(): void
    {
        $fake = $this->fake([]);
        Ai::set('review_moderation', false);
        $order = $this->order();
        $this->post(route('reviews.store', ['locale' => 'en', 'order' => $order->id, 'token' => $order->access_token]), [
            'product_id' => $this->abaya->id, 'rating' => 4, 'comment' => 'Nice', 'author_name' => 'Fatima',
        ]);

        $this->assertNull(Review::sole()->ai_flag);
        $this->assertSame([], $fake->calls);
    }

    public function test_approving_the_third_review_writes_the_summary_for_the_product_page(): void
    {
        $fake = $this->fake(['review_summary' => self::threeLanguages('Customers praise the fabric')]);
        foreach (['Soft fabric', 'Perfect length', 'Fast delivery'] as $comment) {
            Review::create(['product_id' => $this->abaya->id, 'order_id' => $this->order()->id, 'author_name' => 'A', 'rating' => 5, 'comment' => $comment, 'status' => 'pending']);
        }
        $reviews = Review::all();

        $this->actingAs($this->owner)->put(route('admin.reviews.update', ['locale' => 'en', 'review' => $reviews[0]]), ['status' => 'approved']);
        $this->actingAs($this->owner)->put(route('admin.reviews.update', ['locale' => 'en', 'review' => $reviews[1]]), ['status' => 'approved']);
        $this->assertSame([], $fake->calls, 'two reviews are not enough');
        $this->assertNull($this->abaya->fresh()->review_summary);

        $this->actingAs($this->owner)->put(route('admin.reviews.update', ['locale' => 'en', 'review' => $reviews[2]]), ['status' => 'approved']);
        $this->assertSame('Customers praise the fabric ar', $this->abaya->fresh()->review_summary['ar']);
        $this->assertSame(3, $this->abaya->fresh()->review_summary['count']);
        $this->assertStringContainsString('Fast delivery', $fake->prompt('review_summary'));

        $this->get('/en/products/black-abaya')->assertOk()->assertSee('What customers say')->assertSee('Customers praise the fabric en');

        // Rejecting one again drops below three: the summary goes.
        $this->actingAs($this->owner)->put(route('admin.reviews.update', ['locale' => 'en', 'review' => $reviews[0]]), ['status' => 'rejected']);
        $this->assertNull($this->abaya->fresh()->review_summary);
    }

    public function test_the_summary_command_covers_products_reviewed_before(): void
    {
        $this->fake(['review_summary' => self::threeLanguages('Loved')]);
        foreach (['Soft', 'Long', 'Fast'] as $comment) {
            Review::create(['product_id' => $this->abaya->id, 'order_id' => $this->order()->id, 'author_name' => 'A', 'rating' => 5, 'comment' => $comment, 'status' => 'approved', 'approved_at' => now()]);
        }

        $this->artisan('ai:review-summaries')->expectsOutputToContain('1 of 1 products done.')->assertSuccessful();
        $this->assertSame('Loved nl', $this->abaya->fresh()->review_summary['nl']);
    }

    // ---- Contact messages ----

    public function test_a_contact_message_is_sorted_and_urgent_ones_get_their_own_tab(): void
    {
        $fake = $this->fake(['message' => ['category' => 'delivery', 'priority' => 'urgent']]);

        $this->post(route('contact.store', ['locale' => 'en']), [
            'name' => 'Fatima', 'email' => 'fatima@example.com', 'subject' => 'Parcel', 'message' => 'My parcel arrived damaged, the abaya is torn.',
        ])->assertRedirect();

        $message = \App\Models\ContactMessage::sole();
        $this->assertSame('urgent', $message->ai_priority);
        $this->assertSame('delivery', $message->ai_category);
        $this->assertStringContainsString('arrived damaged', $fake->prompt('message'));

        $this->actingAs($this->owner)->get(route('admin.messages.index', ['locale' => 'en', 'filter' => 'urgent']))
            ->assertOk()->assertSee('Urgent')->assertSee('Delivery')->assertSee('Parcel');

        $message->update(['read_at' => now()]);
        $this->actingAs($this->owner)->get(route('admin.messages.index', ['locale' => 'en', 'filter' => 'urgent']))->assertDontSee('My parcel arrived');
    }

    // ---- Problem reports ----

    public function test_a_problem_report_gets_a_first_reading_with_the_screenshot(): void
    {
        \Illuminate\Support\Facades\Storage::fake(\App\Models\IssueReport::DISK);
        \App\Support\IssueReporting::setAudience('everyone');
        $fake = $this->fake(['issue' => [
            'summary' => self::threeLanguages('The cart button does nothing'),
            'cause' => self::threeLanguages('A script error on mobile'),
            'priority' => 'high',
        ]]);

        $this->postJson('/en/issue-reports', [
            'description' => 'I cannot add the abaya to my cart.',
            'page_url' => 'http://localhost/en/products/black-abaya',
            'viewport' => '390x844',
            'screenshot' => \Illuminate\Http\UploadedFile::fake()->image('shot.png', 390, 844),
        ])->assertCreated();

        $report = \App\Models\IssueReport::sole();
        $this->assertSame('high', $report->ai_priority);
        $this->assertSame('A script error on mobile ar', $report->ai_cause['ar']);
        $this->assertCount(1, collect($fake->calls[0]['content'])->where('type', 'image'));

        $this->actingAs($this->owner)->get(route('admin.issue-reports.index', ['locale' => 'en']))
            ->assertOk()->assertSee('AI reading')->assertSee('The cart button does nothing en')->assertSee('High priority');
    }

    // ---- WhatsApp replies ----

    public function test_whatsapp_replies_use_the_order_and_are_for_message_staff(): void
    {
        $order = $this->order();
        $fake = $this->fake(['whatsapp' => ['reply' => 'Hoi Fatima, je bestelling is bezorgd.', 'language' => 'nl', 'to_check' => '']]);

        $this->actingAs($this->owner)->get(route('admin.ai.whatsapp', ['locale' => 'en']))->assertOk()->assertSee('Write a reply');
        $this->actingAs($this->owner)->postJson(route('admin.ai.whatsapp.draft', ['locale' => 'en']), [
            'message' => 'Waar is mijn bestelling?', 'order' => '#00' . $order->id,
        ])->assertOk()->assertJsonPath('reply', 'Hoi Fatima, je bestelling is bezorgd.')->assertJsonPath('order', str_pad((string) $order->id, 6, '0', STR_PAD_LEFT));

        $prompt = $fake->prompt('whatsapp');
        $this->assertStringContainsString('status delivered', $prompt);
        $this->assertStringContainsString('customer first name Fatima', $prompt);
        $this->assertStringNotContainsString('Teststraat', $prompt, 'no address');

        $staff = User::factory()->create(['role' => 'staff', 'permissions' => ['orders']]);
        $this->actingAs($staff)->get(route('admin.ai.whatsapp', ['locale' => 'en']))->assertForbidden();
    }

    public function test_the_summary_is_hidden_when_switched_off(): void
    {
        Review::create(['product_id' => $this->abaya->id, 'order_id' => $this->order()->id, 'author_name' => 'A', 'rating' => 5, 'comment' => 'Nice', 'status' => 'approved', 'approved_at' => now()]);
        $this->abaya->forceFill(['review_summary' => self::threeLanguages('Summary') + ['count' => 3]])->save();
        Ai::set('review_summaries', false);

        $this->get('/en/products/black-abaya')->assertOk()->assertDontSee('What customers say');
    }
}
