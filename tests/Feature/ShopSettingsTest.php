<?php

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\Setting;
use App\Models\User;
use App\Support\Invoices;
use App\Support\Shipping;
use App\Support\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class ShopSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.business.address' => null, 'shop.business.kvk' => null, 'shop.business.vat_id' => null, 'shop.business.iban' => null]);
        $this->owner = User::factory()->create(['role' => 'admin']);
    }

    private function save(array $data = [])
    {
        $form = ShopSettings::current();
        $form['notify_emails'] = implode(', ', $form['notify_emails']);
        $form['cod_enabled'] = $form['cod_enabled'] ? '1' : '0';

        return $this->actingAs($this->owner)->put('/en/admin/settings', $data + $form);
    }

    public function test_only_the_owner_can_open_and_change_the_settings(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'permissions' => ['orders', 'products']]);
        $this->actingAs($staff)->get('/en/admin/settings')->assertForbidden();
        $this->actingAs($staff)->put('/en/admin/settings', ['business_name' => 'Hacked'])->assertForbidden();
        $this->assertNull(Setting::get('shop'));

        foreach (['nl', 'en', 'ar'] as $locale) {
            $this->actingAs($this->owner)->get("/$locale/admin/settings")->assertOk()->assertDontSee('settings.');
        }
    }

    public function test_saved_details_are_used_in_the_shop_and_on_invoices(): void
    {
        $this->assertCount(3, Invoices::missingBusinessDetails());

        $this->save([
            'business_address' => 'Teststraat 1, 1000 AA Amsterdam',
            'business_kvk' => '1234 5678',
            'business_vat_id' => 'nl 001234567 b01',
            'business_iban' => 'nl91 abna 0417 1643 00',
            'shipping_flat_rate' => '6,50',
            'shipping_free_threshold' => '80',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame([], Invoices::missingBusinessDetails());
        $this->assertSame('12345678', config('shop.business.kvk'));
        $this->assertSame('NL001234567B01', config('shop.business.vat_id'));
        $this->assertSame('NL91ABNA0417164300', config('shop.business.iban'));
        $this->assertSame(6.5, Shipping::cost(79.99));
        $this->assertSame(0.0, Shipping::cost(80));
        $this->get('/en/contact')->assertOk()->assertSee('Teststraat 1');
    }

    public function test_only_differences_are_stored_and_the_env_value_returns(): void
    {
        $env = config('shop.contact_email');

        $this->save(['contact_email' => 'hello@example.com']);
        $this->assertSame(['contact_email' => 'hello@example.com'], json_decode(Setting::get('shop'), true));

        // A later change in .env still counts for everything else.
        config(['shop.business.name' => 'New name']);
        ShopSettings::apply();
        $this->assertSame('New name', config('shop.business.name'));

        $this->save(['contact_email' => $env]);
        $this->assertSame([], json_decode(Setting::get('shop'), true));
        $this->assertSame($env, config('shop.contact_email'));
    }

    public function test_a_default_social_link_can_be_hidden(): void
    {
        config(['shop.social.instagram' => 'https://www.instagram.com/default/']);
        $this->save(['social_instagram' => '']);

        $this->get('/en')->assertOk()->assertDontSee('instagram.com/default');
    }

    public function test_wrong_values_are_refused_and_nothing_is_saved(): void
    {
        $this->save([
            'business_kvk' => '123',
            'business_vat_id' => 'NL123',
            'business_iban' => 'NL91ABNA0417164301',
            'notify_emails' => 'good@example.com, wrong',
            'return_days' => '7',
            'delivery_days_min' => '5',
            'delivery_days_max' => '2',
            'social_x' => 'javascript:alert(1)',
            'shipping_flat_rate' => '-1',
        ])->assertSessionHasErrors(['business_kvk', 'business_vat_id', 'business_iban', 'notify_emails.1', 'return_days', 'delivery_days_max', 'social_x', 'shipping_flat_rate']);

        $this->assertNull(Setting::get('shop'));

        // The form comes back with what was typed.
        $this->actingAs($this->owner)->get('/en/admin/settings')->assertOk()
            ->assertSee('good@example.com, wrong')
            ->assertSee('One of these email addresses is not correct.');
    }

    public function test_several_people_can_get_the_order_email(): void
    {
        $this->save(['notify_emails' => 'a@example.com; b@example.com, a@example.com'])->assertSessionHasNoErrors();

        $this->assertSame(['a@example.com', 'b@example.com'], config('shop.order_notifications.emails'));
    }

    public function test_the_checklist_shows_what_is_missing(): void
    {
        config(['services.mollie.key' => 'test_abc']);
        $list = ShopSettings::checklist();
        $this->assertFalse($list['address']);
        $this->assertFalse($list['products']);
        $this->assertFalse($list['mollie'], 'A test key takes no real money.');
        $this->actingAs($this->owner)->get('/en/admin')->assertSee('before you can sell');

        config(['mail.default' => 'smtp', 'services.mollie.key' => null]);
        $category = \App\Models\Category::create(['name' => 'Abayas', 'slug' => 'abayas']);
        $product = \App\Models\Product::create(['name' => 'Abaya', 'slug' => 'abaya', 'short_description' => 'Soft', 'long_description' => 'Soft crepe', 'price' => 40, 'stock' => 3, 'category_id' => $category->id, 'is_active' => true]);
        $this->assertFalse(ShopSettings::checklist()['photos']);
        $product->images()->create(['path' => 'products/a.jpg', 'is_primary' => true]);
        $this->save(['business_address' => 'Teststraat 1', 'business_kvk' => '12345678', 'business_vat_id' => 'NL001234567B01']);

        $this->assertSame(0, ShopSettings::openSteps());
        $this->actingAs($this->owner)->get('/en/admin')->assertOk()->assertDontSee('before you can sell');
    }

    public function test_the_activity_log_names_the_fields_but_not_their_values(): void
    {
        $this->save(['business_iban' => 'NL91ABNA0417164300']);

        $activity = AdminActivity::where('subject_type', 'settings')->sole();
        $this->assertSame('IBAN', $activity->subject_label);
        $this->actingAs($this->owner)->get('/en/admin/activity')->assertOk()->assertSee('the shop settings')->assertDontSee('NL91ABNA');

        $this->save();
        $this->assertSame(1, AdminActivity::where('subject_type', 'settings')->count());
    }

    public function test_the_texts_exist_in_every_language(): void
    {
        $keys = fn (string $locale) => array_keys(Arr::dot(require lang_path("$locale/settings.php")));
        $this->assertSame($keys('en'), $keys('nl'));
        $this->assertSame($keys('en'), $keys('ar'));
    }
}
