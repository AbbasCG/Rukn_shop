<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\Ai\Ai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeAi;
use Tests\TestCase;

class AiMarketingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.daily_limit' => 60]);
        $this->owner = User::factory()->create(['role' => 'admin']);
        $this->product = Product::factory()->for(Category::factory()->create(['name' => 'Abayas']))->create([
            'name' => 'Linnen abaya', 'slug' => 'linnen-abaya', 'short_description' => 'Luchtig.', 'price' => 89, 'is_active' => true,
        ]);
    }

    private function fake(array $answers): FakeAi
    {
        $fake = new FakeAi($answers);
        $this->app->instance(Ai::class, $fake);

        return $fake;
    }

    private function seoAnswer(): \Closure
    {
        return fn ($call) => [
            'seo' => collect(['nl', 'en', 'ar'])->mapWithKeys(fn ($l) => [$l => ['title' => "Title $l", 'description' => "Description $l", 'feed_title' => "Feed $l"]])->all(),
            'photos' => collect($this->product->images()->pluck('id'))->map(fn ($id) => ['id' => $id, 'nl' => "Foto $id", 'en' => "Photo $id", 'ar' => "صورة $id"])->all(),
        ];
    }

    public function test_the_ai_page_switches_features(): void
    {
        $this->actingAs($this->owner)->get(route('admin.ai.index', ['locale' => 'en']))
            ->assertOk()->assertSee('Shopping assistant in the shop')->assertSee('Review check');

        $this->assertFalse(Ai::on('assistant'));
        $this->assertTrue(Ai::on('review_moderation'));

        $this->actingAs($this->owner)->put(route('admin.ai.update', ['locale' => 'en']), [
            'features' => ['assistant' => '1', 'review_moderation' => '0'],
        ])->assertRedirect();

        $this->assertTrue(Ai::on('assistant'));
        $this->assertFalse(Ai::on('review_moderation'));
        $this->assertFalse(Ai::on('smart_search'), 'missing from the form means off');

        config(['services.anthropic.key' => null]);
        $this->assertFalse(Ai::on('assistant'), 'nothing runs without a key');
        $this->actingAs($this->owner)->get(route('admin.ai.index', ['locale' => 'en']))->assertNotFound();
    }

    public function test_only_the_owner_opens_the_ai_page(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'permissions' => User::PERMISSIONS]);
        $this->actingAs($staff)->get(route('admin.ai.index', ['locale' => 'en']))->assertForbidden();
    }

    public function test_seo_texts_and_photo_descriptions_are_written_and_used(): void
    {
        Storage::fake('public');
        config(['shop.media_disk' => 'public']);
        $path = UploadedFile::fake()->image('a.jpg', 800, 1000)->store('products', 'public');
        $image = $this->product->images()->create(['path' => $path, 'is_primary' => true]);
        $fake = $this->fake(['seo' => $this->seoAnswer()]);

        $this->actingAs($this->owner)->postJson(route('admin.products.ai-seo', ['locale' => 'en', 'product' => $this->product]))
            ->assertOk()->assertJsonPath('seo.ar.title', 'Title ar')->assertJsonPath('photos', 1);

        $this->assertSame('Feed nl', $this->product->fresh()->seoText('feed_title', 'nl'));
        $this->assertSame('Photo ' . $image->id, $image->fresh()->altText('en'));
        $this->assertCount(1, collect($fake->calls[0]['content'])->where('type', 'image'));

        $this->get('/en/products/linnen-abaya')->assertOk()
            ->assertSee('<title>Title en', false)
            ->assertSee('Description en')
            ->assertSee('alt="Photo ' . $image->id . '"', false);
    }

    public function test_the_product_form_saves_edited_seo_texts(): void
    {
        $this->actingAs($this->owner)->put("/en/admin/products/{$this->product->id}", [
            'name' => 'Linnen abaya', 'category_id' => $this->product->category_id, 'price' => 89, 'stock' => 3,
            'short_description' => 'Luchtig.', 'is_active' => '1',
            'seo' => ['nl' => ['title' => ' Linnen abaya kopen ', 'description' => '', 'feed_title' => ''], 'en' => ['title' => '']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(['nl' => ['title' => 'Linnen abaya kopen']], $this->product->fresh()->seo);
    }

    public function test_social_posts_come_in_three_languages_with_hashtags(): void
    {
        $fake = $this->fake(['social' => [
            'posts' => collect(['nl', 'en', 'ar'])->mapWithKeys(fn ($l) => [$l => ['caption' => "Caption $l", 'short' => "Short $l"]])->all(),
            'hashtags' => ['abaya', '#modestfashion', 'عباية كتان'],
            'reel_idea' => 'Film the fabric moving.',
        ]]);

        $this->actingAs($this->owner)->postJson(route('admin.products.ai-social', ['locale' => 'en', 'product' => $this->product]))
            ->assertOk()
            ->assertJsonPath('posts.ar.caption', 'Caption ar')
            ->assertJsonPath('hashtags', ['#abaya', '#modestfashion', '#عبايةكتان'])
            ->assertJsonPath('reel_idea', 'Film the fabric moving.');
        $this->assertStringContainsString('link in bio', $fake->prompt('social'));
    }

    public function test_the_seo_command_fills_products_without_seo(): void
    {
        $this->fake(['seo' => $this->seoAnswer()]);
        Product::factory()->for($this->product->category)->create(['seo' => ['nl' => ['title' => 'Already']]]);

        $this->artisan('ai:seo')->expectsOutputToContain('1 of 1 products done.')->assertSuccessful();
        $this->assertSame('Title nl', $this->product->fresh()->seoText('title', 'nl'));
    }

    public function test_the_newsletter_writer_uses_products_and_working_codes(): void
    {
        \App\Models\Coupon::create(['code' => 'SUMMER', 'type' => 'free_shipping', 'is_active' => true]);
        \App\Models\Coupon::create(['code' => 'OLD', 'type' => 'free_shipping', 'is_active' => false]);
        $fake = $this->fake(['newsletter' => collect(['nl', 'en', 'ar'])->mapWithKeys(fn ($l) => [$l => ['subject' => "Subject $l", 'body' => "Hello $l"]])->all()]);

        $this->actingAs($this->owner)->postJson(route('admin.newsletters.ai-write', ['locale' => 'en']), [
            'brief' => 'Summer linen is in', 'products' => [$this->product->id],
        ])->assertOk()->assertJsonPath('ar.subject', 'Subject ar')->assertJsonPath('nl.body', 'Hello nl');

        $prompt = $fake->prompt('newsletter');
        $this->assertStringContainsString('Linnen abaya', $prompt);
        $this->assertStringContainsString('SUMMER', $prompt);
        $this->assertStringNotContainsString('"OLD"', $prompt);

        $this->actingAs($this->owner)->postJson(route('admin.newsletters.ai-write', ['locale' => 'en']), ['brief' => ''])->assertUnprocessable();
    }

    public function test_the_feed_uses_the_ai_shopping_title(): void
    {
        $this->product->forceFill(['seo' => ['nl' => ['feed_title' => 'Linnen abaya marineblauw ruime pasvorm']]])->save();

        $this->get('/nl/feeds/products.xml')->assertOk()->assertSee('Linnen abaya marineblauw ruime pasvorm');
    }
}
