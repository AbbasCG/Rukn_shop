<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CouponDatesTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['shop.shipping.free_threshold' => 50, 'shop.shipping.flat_rate' => 4.95, 'shop.vat.rate' => 21]);
        $this->product = Product::factory()->for(Category::factory())->create(['name' => 'Gold Mabkhara', 'price' => 30, 'stock' => 10, 'is_active' => true]);

        // 1 December 2026, 10:00 in Amsterdam.
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Europe/Amsterdam'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function addToCart(): void
    {
        $this->postJson('/en/cart', ['product_id' => $this->product->id, 'quantity' => 1])->assertOk();
    }

    private function applyCode(string $code)
    {
        return $this->from('/en/cart')->post('/en/cart/coupon', ['code' => $code]);
    }

    private function checkout()
    {
        return $this->post('/en/checkout', [
            'name' => 'Fatima', 'email' => 'f@example.com', 'phone' => '0612345678',
            'address_line1' => 'Teststraat 1', 'postal_code' => '1234AB', 'city' => 'Amsterdam',
            'country' => 'NL', 'shipping_method' => 'flat', 'payment_method' => 'cod',
        ]);
    }

    public function test_a_code_without_dates_always_works(): void
    {
        Coupon::create(['code' => 'GRATIS', 'is_active' => true]);
        $this->addToCart();

        $this->applyCode('GRATIS')->assertSessionHas('success', 'Code GRATIS applied.');
    }

    public function test_the_start_and_end_days_both_count(): void
    {
        Coupon::create(['code' => 'TODAY', 'is_active' => true, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-01']);
        $this->addToCart();

        $this->applyCode('TODAY')->assertSessionHas('success', 'Code TODAY applied.');
        $this->get('/en/cart')->assertSee('Free (code TODAY)');
    }

    public function test_a_code_that_has_not_started_says_from_when(): void
    {
        Coupon::create(['code' => 'EID', 'is_active' => true, 'starts_on' => '2026-12-10']);
        $this->addToCart();

        $this->applyCode('EID')->assertSessionHasErrors(['code' => 'This code can be used from 10 December 2026.'], null, 'coupon');
        $this->get('/en/cart')->assertSee('€34.95');
    }

    public function test_an_expired_code_is_refused(): void
    {
        Coupon::create(['code' => 'RAMADAN', 'is_active' => true, 'ends_on' => '2026-11-30']);
        $this->addToCart();

        $this->applyCode('RAMADAN')->assertSessionHasErrors(['code' => 'This code has expired.'], null, 'coupon');
    }

    public function test_days_follow_amsterdam_time_not_utc(): void
    {
        // 30 Nov 23:30 UTC is already 1 December in Amsterdam.
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 23, 30, 0, 'UTC'));
        Coupon::create(['code' => 'DEC', 'is_active' => true, 'starts_on' => '2026-12-01']);
        $this->addToCart();

        $this->applyCode('DEC')->assertSessionHas('success', 'Code DEC applied.');
    }

    public function test_a_code_that_expires_while_in_the_cart_is_dropped_at_checkout(): void
    {
        Coupon::create(['code' => 'LASTDAY', 'is_active' => true, 'ends_on' => '2026-12-01']);
        $this->addToCart();
        $this->applyCode('LASTDAY')->assertSessionHas('success');

        Carbon::setTestNow(Carbon::create(2026, 12, 2, 9, 0, 0, 'Europe/Amsterdam'));

        $this->get('/en/cart')->assertSee('€34.95')->assertDontSee('Free (code LASTDAY)');
        $this->checkout()->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertNull($order->coupon_code);
        $this->assertSame(0, Coupon::where('code', 'LASTDAY')->value('uses_count'));
    }

    // ---- Admin ----

    public function test_admin_sets_and_clears_the_validity_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.coupons.store', ['locale' => 'en']), [
            'code' => 'winter', 'is_active' => '1', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31',
        ])->assertRedirect(route('admin.coupons.index', ['locale' => 'en']));

        $coupon = Coupon::where('code', 'WINTER')->firstOrFail();
        $this->assertSame('2026-12-01', $coupon->starts_on->toDateString());
        $this->assertSame('2026-12-31', $coupon->ends_on->toDateString());

        $this->actingAs($admin)->put(route('admin.coupons.update', ['locale' => 'en', 'coupon' => $coupon]), [
            'code' => 'WINTER', 'is_active' => '1', 'starts_on' => '', 'ends_on' => '',
        ])->assertRedirect();

        $coupon->refresh();
        $this->assertNull($coupon->starts_on);
        $this->assertNull($coupon->ends_on);
    }

    public function test_admin_cannot_end_a_code_before_it_starts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.coupons.store', ['locale' => 'en']), [
            'code' => 'BACKWARDS', 'is_active' => '1', 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-01',
        ])->assertSessionHasErrors(['ends_on' => 'The end date cannot be before the start date.']);

        $this->assertDatabaseMissing('coupons', ['code' => 'BACKWARDS']);
    }

    public function test_admin_list_shows_scheduled_and_expired_codes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Coupon::create(['code' => 'LATER', 'is_active' => true, 'starts_on' => '2026-12-20']);
        Coupon::create(['code' => 'GONE', 'is_active' => true, 'ends_on' => '2026-11-01']);
        Coupon::create(['code' => 'NOW', 'is_active' => true, 'ends_on' => '2026-12-31']);

        $this->actingAs($admin)->get(route('admin.coupons.index', ['locale' => 'en']))
            ->assertOk()
            ->assertSee('Scheduled')
            ->assertSee('Expired')
            ->assertSee('From 20 Dec 2026')
            ->assertSee('Until 31 Dec 2026');
    }
}
