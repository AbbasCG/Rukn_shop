<?php

namespace Tests\Feature;

use App\Mail\WeeklyDigestMail;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Support\Ai\AiException;
use App\Support\Ai\DigestWriter;
use App\Support\WeeklyDigest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WeeklyDigestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Monday 7 December 2026, 08:00 in Amsterdam: last week is 30 Nov – 6 Dec.
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 0, 0, 'Europe/Amsterdam'));
        config([
            'shop.order_notifications.emails' => ['owner@rukn.test'],
            'shop.order_notifications.locale' => 'en',
            'shop.order_notifications.low_stock_threshold' => 5,
            'services.anthropic.key' => 'test-key',
            'services.anthropic.daily_limit' => 60,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function order(string $placed, float $total, string $product, int $qty, string $status = 'delivered'): Order
    {
        $order = new Order([
            'email' => 'c@example.com', 'name' => 'C', 'status' => $status, 'payment_status' => 'paid', 'payment_method' => 'cod',
            'address_line1' => 'A', 'postal_code' => '1', 'city' => 'B', 'country' => 'NL',
            'subtotal' => $total, 'shipping_cost' => 0, 'total' => $total,
        ]);
        $order->created_at = Carbon::parse($placed, 'Europe/Amsterdam')->utc(); // stored as UTC, like real orders
        $order->save();
        $order->items()->create(['product_name' => $product, 'quantity' => $qty, 'price' => $total / $qty]);

        return $order;
    }

    private function fakeWriter(?\Closure $answer = null): object
    {
        $fake = new class extends DigestWriter
        {
            public ?\Closure $answer = null;

            public array $calls = [];

            protected function ask(string $system, array $content, array $schema): string
            {
                $this->calls[] = compact('system', 'content');

                return $this->answer ? ($this->answer)() : json_encode([
                    'headline' => 'A good week for abayas.',
                    'summary' => 'Sales were €200.00 from 2 orders.',
                    'suggestions' => ['Restock Navy Abaya.', 'Approve the waiting review.'],
                ]);
            }
        };
        $fake->answer = $answer;
        $this->app->instance(DigestWriter::class, $fake);

        return $fake;
    }

    public function test_the_numbers_cover_last_week_against_the_week_before(): void
    {
        $category = Category::factory()->create();
        $this->order('2026-12-01 10:00', 120, 'Navy Abaya', 2);
        $this->order('2026-12-06 23:30', 80, 'Gold Mabkhara', 1);          // Sunday night, still last week
        $this->order('2026-12-07 00:30', 999, 'Next week', 1);             // this week: not counted
        $this->order('2026-11-25 12:00', 100, 'Navy Abaya', 1);            // the week before
        $this->order('2026-12-02 12:00', 500, 'Cancelled', 1, 'cancelled');
        Product::factory()->for($category)->create(['name' => 'Low One', 'stock' => 2, 'is_active' => true]);
        Product::factory()->for($category)->create(['name' => 'Gone One', 'stock' => 0, 'is_active' => true]);
        Review::create(['product_id' => Product::first()->id, 'author_name' => 'R', 'rating' => 4, 'comment' => 'ok', 'status' => 'pending', 'locale' => 'en']);
        ContactMessage::create(['name' => 'M', 'email' => 'm@example.com', 'message' => 'Hi', 'locale' => 'en']);

        $facts = WeeklyDigest::lastWeek()->build();

        $this->assertSame(['2026-11-30', '2026-12-06'], [$facts['from'], $facts['to']]);
        $this->assertEquals(200.0, $facts['sales']['revenue']);
        $this->assertSame(2, $facts['sales']['orders']);
        $this->assertEquals(100.0, $facts['sales']['previous_revenue']);
        $this->assertEquals(100.0, $facts['sales']['change']['revenue']);
        $this->assertSame('Navy Abaya', $facts['top_products'][0]['name']);
        $this->assertSame(2, $facts['top_products'][0]['units']);
        $this->assertSame([['name' => 'Low One', 'stock' => 2]], $facts['stock']['low']);
        $this->assertSame(['Gone One'], $facts['stock']['sold_out']);
        $this->assertSame(1, $facts['reviews']['waiting_for_approval']);
        $this->assertSame(1, $facts['messages']['unread']);
    }

    public function test_the_command_sends_the_email_with_the_ai_summary(): void
    {
        Mail::fake();
        $fake = $this->fakeWriter();
        $this->order('2026-12-02 10:00', 120, 'Navy Abaya', 2);

        $this->artisan('shop:weekly-digest')->assertSuccessful();

        Mail::assertQueued(WeeklyDigestMail::class, function (WeeklyDigestMail $mail) {
            return $mail->hasTo('owner@rukn.test') && $mail->ai['headline'] === 'A good week for abayas.';
        });
        $prompt = $fake->calls[0]['content'][0]['text'];
        $this->assertStringContainsString('Write the weekly summary in English', $prompt);
        $this->assertStringContainsString('"revenue": 120', $prompt);
        $this->assertStringNotContainsString('c@example.com', $prompt, 'no customer data');
        $this->assertStringContainsString('Use only the numbers given', $fake->calls[0]['system']);
    }

    public function test_without_ai_or_when_ai_fails_the_numbers_still_go_out(): void
    {
        Mail::fake();
        $this->fakeWriter(fn () => throw new AiException('busy'));

        $this->artisan('shop:weekly-digest')->assertSuccessful();
        Mail::assertQueued(WeeklyDigestMail::class, fn ($mail) => $mail->ai === null);

        config(['services.anthropic.key' => null]);
        $this->artisan('shop:weekly-digest')->assertSuccessful();
        Mail::assertQueued(WeeklyDigestMail::class, 2);
    }

    public function test_the_stock_forecast_warns_before_a_bestseller_runs_out(): void
    {
        $category = Category::factory()->create();
        $fast = Product::factory()->for($category)->create(['name' => 'Fast Abaya', 'stock' => 10, 'is_active' => true]);
        $slow = Product::factory()->for($category)->create(['name' => 'Slow Abaya', 'stock' => 10, 'is_active' => true]);
        // Fast: 28 sold in four weeks = 1 a day, 10 left = 10 days. Slow: 2 sold = 140 days.
        $this->order('2026-11-20 10:00', 280, 'Fast Abaya', 28)->items()->update(['product_id' => $fast->id]);
        $this->order('2026-11-21 10:00', 20, 'Slow Abaya', 2)->items()->update(['product_id' => $slow->id]);

        $facts = WeeklyDigest::lastWeek()->build();
        $this->assertSame([['name' => 'Fast Abaya', 'stock' => 10, 'days_left' => 10]], $facts['stock']['forecast']);

        $html = (new WeeklyDigestMail($facts))->render();
        $this->assertStringContainsString('At this pace, almost gone', $html);
        $this->assertStringContainsString('Fast Abaya: about 10 days left (10 in stock)', $html);
    }

    public function test_the_email_shows_the_numbers_and_the_summary(): void
    {
        $category = Category::factory()->create();
        $this->order('2026-12-01 10:00', 120, 'Navy Abaya', 2);
        Product::factory()->for($category)->create(['name' => 'Low One', 'stock' => 2, 'is_active' => true]);
        $facts = WeeklyDigest::lastWeek()->build();

        $html = (new WeeklyDigestMail($facts, ['headline' => 'A good week.', 'summary' => 'Calm and steady.', 'suggestions' => ['Restock Low One.']]))->render();

        $this->assertStringContainsString('30 Nov – 6 Dec 2026', $html);
        $this->assertStringContainsString('A good week.', $html);
        $this->assertStringContainsString('Restock Low One.', $html);
        $this->assertStringContainsString('Navy Abaya', $html);
        $this->assertStringContainsString('2 items', $html);
        $this->assertStringContainsString('Low One', $html);
        $this->assertStringContainsString('€120.00', $html);

        $subject = (new WeeklyDigestMail($facts))->envelope()->subject;
        $this->assertStringContainsString('€120.00', $subject);
        $this->assertStringContainsString('1 orders', $subject);
    }

    public function test_it_is_scheduled_on_monday_morning(): void
    {
        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command ?? '', 'shop:weekly-digest'));

        $this->assertNotNull($event);
        $this->assertSame('0 8 * * 1', $event->expression);
        $this->assertSame('Europe/Amsterdam', $event->timezone);
    }

    public function test_only_the_owner_can_preview_it(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff', 'permissions' => User::PERMISSIONS]);

        $this->actingAs($owner)->get(route('admin.weekly-digest.preview', ['locale' => 'en']))->assertOk()->assertSee('Weekly summary');
        $this->actingAs($staff)->get(route('admin.weekly-digest.preview', ['locale' => 'en']))->assertForbidden();
    }
}
