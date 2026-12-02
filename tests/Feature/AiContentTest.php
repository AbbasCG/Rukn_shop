<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use App\Support\Ai\Ai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeAi;
use Tests\TestCase;

/** Blog (with the AI writer), the season planner and "ask your data". */
class AiContentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $mabkhara;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.daily_limit' => 60]);
        $this->owner = User::factory()->create(['role' => 'admin']);
        $this->mabkhara = Product::factory()->for(Category::factory()->create(['name' => 'Mabkharas']))->create([
            'name' => 'Gouden mabkhara', 'slug' => 'gouden-mabkhara', 'price' => 39.95, 'stock' => 2, 'is_active' => true,
        ]);
    }

    private function fake(array $answers): FakeAi
    {
        $fake = new FakeAi($answers);
        $this->app->instance(Ai::class, $fake);

        return $fake;
    }

    private static function three(string $prefix): array
    {
        return ['nl' => "$prefix nl", 'en' => "$prefix en", 'ar' => "$prefix ar"];
    }

    // ---- Blog ----

    public function test_the_ai_writes_an_article_that_fills_the_form(): void
    {
        $fake = $this->fake(['article' => [
            'slug' => 'How to use an electric mabkhara',
            'articles' => collect(['nl', 'en', 'ar'])->mapWithKeys(fn ($l) => [$l => ['title' => "Title $l", 'excerpt' => "Intro $l", 'body' => "## Step one\n\nText $l"]])->all(),
            'product_ids' => [$this->mabkhara->id, 999],
        ]]);

        $this->actingAs($this->owner)->postJson(route('admin.posts.ai-write', ['locale' => 'en']), ['topic' => 'Using an electric mabkhara'])
            ->assertOk()
            ->assertJsonPath('slug', 'how-to-use-an-electric-mabkhara')
            ->assertJsonPath('title.ar', 'Title ar')
            ->assertJsonPath('product_ids', [(string) $this->mabkhara->id]);
        $this->assertStringContainsString('Gouden mabkhara', $fake->prompt('article'));
        $this->assertSame(0, Post::count(), 'nothing is saved until the owner saves');
    }

    public function test_a_published_article_is_public_safe_and_in_the_sitemap(): void
    {
        $this->actingAs($this->owner)->post(route('admin.posts.store', ['locale' => 'en']), [
            'title' => ['nl' => 'Zo gebruik je een mabkhara', 'en' => 'How to use a mabkhara', 'ar' => ''],
            'excerpt' => ['nl' => 'Korte uitleg.', 'en' => 'A short guide.'],
            'body' => ['nl' => "## Stap een\n\nZet hem aan.\n\n- Veilig\n- Snel", 'en' => "## Step one\n\nSwitch it on. <script>alert(1)</script>"],
            'product_ids' => [$this->mabkhara->id],
            'published' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $post = Post::sole();
        $this->assertSame('zo-gebruik-je-een-mabkhara', $post->slug);
        $this->assertTrue($post->isPublished());
        $this->assertSame(['nl', 'en'], array_keys($post->title), 'empty languages are not stored');

        $this->get('/en/blog')->assertOk()->assertSee('How to use a mabkhara');
        $this->get('/en/blog/zo-gebruik-je-een-mabkhara')->assertOk()
            ->assertSee('<h2>Step one</h2>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Gouden mabkhara')
            ->assertSee('BlogPosting', false);
        // Arabic falls back to Dutch.
        $this->get('/ar/blog/zo-gebruik-je-een-mabkhara')->assertOk()->assertSee('Zo gebruik je een mabkhara')->assertSee('<li>Veilig</li>', false);

        $this->get('/sitemap.xml')->assertOk()->assertSee('/en/blog/zo-gebruik-je-een-mabkhara');
        $this->get('/en')->assertSee(route('blog.index', ['locale' => 'en']));
    }

    public function test_drafts_are_hidden_from_visitors(): void
    {
        Post::create(['slug' => 'draft', 'title' => ['nl' => 'Concept'], 'body' => ['nl' => 'Tekst']]);

        $this->get('/en/blog')->assertOk()->assertDontSee('Concept');
        $this->get('/en/blog/draft')->assertNotFound();
        $this->actingAs($this->owner)->get('/en/blog/draft')->assertOk()->assertSee('not published yet');
        $this->get('/sitemap.xml')->assertDontSee('/blog/draft');
    }

    public function test_only_marketing_staff_manage_the_blog(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'permissions' => ['orders']]);
        $this->actingAs($staff)->get(route('admin.posts.index', ['locale' => 'en']))->assertForbidden();

        $marketing = User::factory()->create(['role' => 'staff', 'permissions' => ['newsletter']]);
        $this->actingAs($marketing)->get(route('admin.posts.index', ['locale' => 'en']))->assertOk();
        $this->actingAs($marketing)->get(route('admin.posts.create', ['locale' => 'en']))->assertOk()->assertSee('Write with AI');
    }

    // ---- Season planner ----

    public function test_the_season_plan_is_made_kept_and_shown(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 10));
        $fake = $this->fake(['seasons' => ['occasions' => [
            ['name' => 'Ramadan', 'date' => '2027-02-08', 'approximate' => true, 'start_on' => '2027-01-20', 'why' => 'Many customers buy new abayas.', 'idea' => 'A Ramadan edit.', 'newsletter_subject' => 'Ready for Ramadan', 'product_ids' => [$this->mabkhara->id]],
            ['name' => 'Old', 'date' => '2026-12-25', 'approximate' => false, 'start_on' => '2026-12-01', 'why' => '-', 'idea' => '-', 'newsletter_subject' => '-', 'product_ids' => []],
        ]]]);

        $this->actingAs($this->owner)->get(route('admin.ai.seasons', ['locale' => 'en']))->assertOk()->assertSee('No plan yet');
        $this->actingAs($this->owner)->postJson(route('admin.ai.seasons.plan', ['locale' => 'en']))->assertOk()->assertJsonCount(1, 'items');
        $this->assertStringContainsString('Today is 2027-01-10', $fake->prompt('seasons'));

        $this->actingAs($this->owner)->get(route('admin.ai.seasons', ['locale' => 'en']))->assertOk()
            ->assertSee('Ramadan')->assertSee('A Ramadan edit.')->assertSee('Gouden mabkhara')->assertDontSee('>Old<', false);
    }

    // ---- Ask your data ----

    public function test_questions_are_answered_from_totals_without_customer_data(): void
    {
        $order = Order::create([
            'status' => 'delivered', 'payment_status' => 'open', 'payment_method' => 'cod', 'locale' => 'nl',
            'name' => 'Fatima El Amrani', 'email' => 'fatima@example.com', 'phone' => '0612345678',
            'address_line1' => 'Teststraat 1', 'postal_code' => '1234AB', 'city' => 'Amsterdam', 'country' => 'NL',
            'subtotal' => 79.90, 'shipping_cost' => 0, 'total' => 79.90,
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $this->mabkhara->id, 'product_name' => 'Gouden mabkhara', 'quantity' => 2, 'price' => 39.95]);
        $fake = $this->fake(['ask' => ['answer' => 'The Gouden mabkhara sold best: 2 units.', 'figures' => [['label' => 'Units', 'value' => '2']]]]);

        $this->actingAs($this->owner)->get(route('admin.ai.ask', ['locale' => 'en']))->assertOk()->assertSee('Which abaya sold best');
        $this->actingAs($this->owner)->postJson(route('admin.ai.ask.answer', ['locale' => 'en']), ['question' => 'What sold best?'])
            ->assertOk()->assertJsonPath('answer', 'The Gouden mabkhara sold best: 2 units.')->assertJsonPath('figures.0.value', '2');

        $prompt = $fake->prompt('ask');
        $this->assertStringContainsString('"units": 2', $prompt);
        $this->assertStringContainsString('79.9', $prompt);
        foreach (['Fatima', 'fatima@example.com', '0612345678', 'Teststraat'] as $private) {
            $this->assertStringNotContainsString($private, $prompt);
        }

        $staff = User::factory()->create(['role' => 'staff', 'permissions' => ['orders']]);
        $this->actingAs($staff)->get(route('admin.ai.ask', ['locale' => 'en']))->assertForbidden();
    }
}
