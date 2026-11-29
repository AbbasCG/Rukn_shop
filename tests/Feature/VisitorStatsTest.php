<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use App\Support\GeoIp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VisitorStatsTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Instagram 300.0';

    private const LAPTOP = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36';

    private Product $abaya;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['shop.visitors.geoip_path' => base_path('tests/fixtures/geoip-test.mmdb'), 'shop.shipping.free_threshold' => 1000, 'shop.shipping.flat_rate' => 0]);
        GeoIp::reset();
        $this->abaya = Product::factory()->for(Category::factory())->create(['name' => 'Black Abaya', 'price' => 49, 'stock' => 5, 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        GeoIp::reset();
        parent::tearDown();
    }

    /** A visitor: browser + IP address. */
    private function as(string $agent, string $ip = '81.2.69.10', array $headers = []): static
    {
        $this->flushHeaders();

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->withHeaders(['User-Agent' => $agent] + $headers);
    }

    public function test_page_views_are_stored_without_ip_or_cookies(): void
    {
        $response = $this->as(self::PHONE, '81.2.69.10', ['Referer' => 'https://l.instagram.com/?u=x'])->get('/ar/products/' . $this->abaya->slug)->assertOk();

        $visit = Visit::sole();
        $this->assertSame('pageview', $visit->type);
        $this->assertSame('products.show', $visit->route);
        $this->assertSame($this->abaya->id, $visit->product_id);
        $this->assertSame('/ar/products/' . $this->abaya->slug, $visit->path);
        $this->assertSame('Instagram', $visit->source);
        $this->assertSame('mobile', $visit->device);
        $this->assertSame('ar', $visit->locale);
        $this->assertSame('BE', $visit->country);
        $this->assertSame(16, strlen($visit->visitor));
        $this->assertStringNotContainsString('81.2.69', json_encode(Visit::first()->getAttributes()));
        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertNotSame('visitor', $cookie->getName());
        }

        // Moving around inside the shop: same visitor, no new source.
        $this->as(self::PHONE, '81.2.69.10', ['Referer' => url('/ar/products')])->get('/ar/cart');
        $second = Visit::latest('id')->first();
        $this->assertSame($visit->visitor, $second->visitor);
        $this->assertNull($second->source);

        // A later page without a referrer (reload, typed address) is not a new "direct" arrival.
        $this->as(self::PHONE, '81.2.69.10')->get('/ar/products');
        $this->assertNull(Visit::latest('id')->first()->source);
        $this->as(self::PHONE, '81.2.69.99')->get('/ar/products');
        $this->assertSame('direct', Visit::latest('id')->first()->source);
    }

    public function test_the_visitor_code_changes_every_day(): void
    {
        $this->travelTo(Carbon::parse('2026-11-20 12:00', 'Europe/Amsterdam'));
        $this->as(self::LAPTOP)->get('/en');
        $this->travelTo(Carbon::parse('2026-11-21 12:00', 'Europe/Amsterdam'));
        $this->as(self::LAPTOP)->get('/en');

        $this->assertSame(2, Visit::distinct()->count('visitor'));
    }

    public function test_bots_admins_and_other_requests_are_not_counted(): void
    {
        $this->as('Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')->get('/en');
        $this->as('facebookexternalhit/1.1')->get('/en/products/' . $this->abaya->slug);
        $this->as('')->get('/en');
        $this->as(self::LAPTOP, '81.2.69.10', ['Sec-Purpose' => 'prefetch'])->get('/en');
        $this->as(self::LAPTOP)->get('/en/does-not-exist');
        $this->as(self::LAPTOP)->getJson('/en/search/suggest?q=abaya');
        $this->as(self::LAPTOP)->get('/en/feeds/products.xml');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->as(self::LAPTOP)->get('/en');
        $this->actingAs(User::factory()->create(['role' => 'staff', 'permissions' => ['orders']]))->as(self::LAPTOP)->get('/en/admin');

        $this->assertSame(0, Visit::count());
    }

    public function test_sources_and_campaigns(): void
    {
        $this->as(self::LAPTOP, '2.16.1.1')->get('/nl?utm_source=ig&utm_medium=story&utm_campaign=ramadan');
        $this->as(self::LAPTOP, '2.16.1.2', ['Referer' => 'https://www.google.nl/'])->get('/nl');
        $this->as(self::LAPTOP, '2.16.1.3', ['Referer' => 'https://forum.example.org/topic'])->get('/nl');
        $this->as(self::LAPTOP, '9.9.9.9')->get('/nl');

        $this->assertSame(['Instagram', 'Google', 'forum.example.org', 'direct'], Visit::orderBy('id')->pluck('source')->all());
        $first = Visit::orderBy('id')->first();
        $this->assertSame('ramadan', $first->utm_campaign);
        $this->assertSame('story', $first->utm_medium);
        $this->assertSame('NL', $first->country);
        $this->assertNull(Visit::orderByDesc('id')->first()->country);   // not in the database
        $this->assertSame('desktop', $first->device);
    }

    public function test_cart_and_order_events_make_the_funnel(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 12:00', 'Europe/Amsterdam'));
        // Visitor 1 buys, visitor 2 adds to the cart only, visitor 3 just looks.
        $this->as(self::PHONE, '2.16.0.1')->get('/en/products/' . $this->abaya->slug);
        $this->as(self::PHONE, '2.16.0.1')->postJson('/en/cart', ['product_id' => $this->abaya->id])->assertOk();
        $this->as(self::PHONE, '2.16.0.1')->get('/en/checkout')->assertOk();
        $this->as(self::PHONE, '2.16.0.1')->post('/en/checkout', [
            'name' => 'Fatima', 'email' => 'f@example.com', 'phone' => '0612345678', 'address_line1' => 'Teststraat 1',
            'postal_code' => '1234AB', 'city' => 'Amsterdam', 'country' => 'NL', 'shipping_method' => 'flat', 'payment_method' => 'cod',
        ])->assertRedirect();
        $this->flushSession();
        $this->as(self::LAPTOP, '2.16.0.2')->get('/en/products/' . $this->abaya->slug);
        $this->as(self::LAPTOP, '2.16.0.2')->postJson('/en/cart', ['product_id' => $this->abaya->id]);
        $this->as(self::LAPTOP, '2.16.0.3')->get('/en');

        $this->assertSame(1, Visit::where('type', 'order')->count());
        $this->assertSame(2, Visit::where('type', 'cart')->count());

        $owner = User::factory()->create(['role' => 'admin']);
        $page = $this->actingAs($owner)->get('/en/admin/visitors?range=7d')->assertOk();
        $data = $page->viewData('data');
        $this->assertSame(3, $data['totals']['visitors']);
        $this->assertSame(1, $data['totals']['orders']);
        $this->assertEquals(33.33, $data['totals']['conversion']);
        $this->assertSame([3, 2, 2, 1, 1], array_column($data['funnel'], 'count'));
        $this->assertSame('Black Abaya', $data['products'][0]['name']);
        $this->assertSame(2, $data['products'][0]['visitors']);
        $this->assertSame('mobile', collect($data['devices'])->sortBy('key')->values()->last()['key']);

        $page->assertSee('From visit to order')->assertSee('Black Abaya')->assertSee('Netherlands')->assertSee('IP Geolocation by DB-IP');
    }

    public function test_the_admin_page_access_and_translations(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/en/admin/visitors')->assertOk()->assertSee('No visitors counted in this period yet.');
        $this->get('/ar/admin/visitors')->assertOk()->assertSee('الزوار')->assertSee('من الزيارة إلى الطلب');
        $this->get('/en/admin')->assertSee(route('admin.visitors.index', ['locale' => 'en']));

        $this->actingAs(User::factory()->create(['role' => 'staff', 'permissions' => ['reports']]))->get('/en/admin/visitors')->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'staff', 'permissions' => ['orders']]))->get('/en/admin/visitors')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/en/admin/visitors')->assertForbidden();
    }

    public function test_old_visits_are_deleted_and_privacy_policy(): void
    {
        Visit::create(['day' => now()->subMonths(26)->toDateString(), 'visitor' => str_repeat('a', 16), 'created_at' => now()]);
        Visit::create(['day' => now()->subMonths(2)->toDateString(), 'visitor' => str_repeat('b', 16), 'created_at' => now()]);
        $this->artisan('model:prune', ['--model' => [Visit::class]]);
        $this->assertSame(1, Visit::count());

        $this->get('/en/privacy-policy')->assertSee('Visitor statistics (anonymous, no cookies)')->assertSee('the IP address itself is never stored');
    }

    public function test_device_detection(): void
    {
        $this->assertSame('tablet', \App\Support\VisitTracker::device('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X)'));
        $this->assertSame('tablet', \App\Support\VisitTracker::device('Mozilla/5.0 (Linux; Android 13; SM-X200) AppleWebKit/537.36 Safari/537.36'));
        $this->assertSame('mobile', \App\Support\VisitTracker::device('Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 Mobile Safari/537.36'));
        $this->assertSame('desktop', \App\Support\VisitTracker::device(self::LAPTOP));
    }
}
