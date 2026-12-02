<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\ProductSpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class ProductTranslationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->category = Category::factory()->create(['is_active' => true]);
    }

    private function translatedProduct(array $attributes = []): Product
    {
        return Product::factory()->for($this->category)->create($attributes + [
            'name' => 'Linnen abaya',
            'slug' => 'linnen-abaya',
            'short_description' => 'Luchtig en ruim.',
            'long_description' => 'Het hele verhaal.',
            'specifications' => [['key' => 'Stof', 'value' => 'Linnen']],
            'is_active' => true,
            'translations' => [
                'en' => ['name' => 'Linen abaya', 'short_description' => 'Airy and loose.', 'specifications' => [['key' => 'Fabric', 'value' => 'Linen']]],
                'ar' => ['name' => 'عباية كتان', 'short_description' => 'خفيفة وواسعة.', 'long_description' => 'القصة كاملة.'],
            ],
        ]);
    }

    public function test_texts_follow_the_current_language_and_fall_back_to_dutch(): void
    {
        $product = $this->translatedProduct();

        app()->setLocale('nl');
        $this->assertSame('Linnen abaya', $product->name);
        $this->assertSame([['key' => 'Stof', 'value' => 'Linnen']], $product->specifications);

        app()->setLocale('en');
        $this->assertSame('Linen abaya', $product->name);
        $this->assertSame('Airy and loose.', $product->short_description);
        $this->assertSame('Het hele verhaal.', $product->long_description, 'missing English long text falls back to Dutch');
        $this->assertSame([['key' => 'Fabric', 'value' => 'Linen']], $product->specifications);

        app()->setLocale('ar');
        $this->assertSame('عباية كتان', $product->name);
        $this->assertSame([['key' => 'Stof', 'value' => 'Linnen']], $product->specifications, 'missing Arabic specs fall back to Dutch');

        $this->assertSame('Linnen abaya', $product->baseText('name'));
        $this->assertNull($product->textIn('long_description', 'en'));
    }

    public function test_the_product_page_shows_the_visitor_language(): void
    {
        $this->translatedProduct();

        $this->get('/en/products/linnen-abaya')->assertOk()->assertSee('Linen abaya')->assertSee('Airy and loose.');
        $this->get('/ar/products/linnen-abaya')->assertOk()->assertSee('عباية كتان')->assertSee('القصة كاملة.');
        $this->get('/nl/products/linnen-abaya')->assertOk()->assertSee('Linnen abaya')->assertSee('Het hele verhaal.');
    }

    public function test_search_finds_the_product_in_every_language(): void
    {
        $this->translatedProduct();

        foreach (['عباية كتان', 'Linen', 'Linnen'] as $query) {
            $this->get('/en/products?q=' . urlencode($query))->assertOk()->assertSee('linnen-abaya', false);
        }
    }

    public function test_admin_saves_the_translations(): void
    {
        $this->actingAs($this->admin)->post('/en/admin/products', [
            'name' => 'Linnen abaya',
            'category_id' => $this->category->id,
            'price' => 89,
            'stock' => 4,
            'short_description' => 'Luchtig en ruim.',
            'is_active' => '1',
            'translations' => [
                'en' => ['name' => ' Linen abaya ', 'short_description' => 'Airy.', 'long_description' => '', 'specifications' => [['key' => 'Fabric', 'value' => 'Linen'], ['key' => '', 'value' => '']]],
                'ar' => ['name' => '', 'short_description' => '', 'long_description' => ''],
                'fr' => ['name' => 'Ignored'],
            ],
        ])->assertRedirect();

        $product = Product::firstOrFail();
        $this->assertSame('Linnen abaya', $product->baseText('name'));
        $this->assertSame(['en' => ['name' => 'Linen abaya', 'short_description' => 'Airy.', 'specifications' => [['key' => 'Fabric', 'value' => 'Linen']]]], $product->translations);
    }

    public function test_the_edit_form_shows_each_language_in_its_own_field(): void
    {
        $product = $this->translatedProduct();

        // The admin works in Arabic, but the Dutch tab still holds the Dutch base.
        $html = $this->actingAs($this->admin)->get("/ar/admin/products/{$product->slug}/edit")->assertOk()->getContent();
        $this->assertStringContainsString('name="translations[en][name]"', $html);
        $this->assertStringContainsString('name="translations[ar][short_description]"', $html);
        $this->assertStringContainsString('Linnen abaya', $html);
        $this->assertStringContainsString('Linen abaya', $html);
        $this->assertStringContainsString('عباية كتان', $html);
    }

    public function test_excel_always_uses_the_dutch_base(): void
    {
        $this->translatedProduct();
        app()->setLocale('ar');

        $path = ProductSpreadsheet::export();
        $reader = new Reader();
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break;
        }
        $reader->close();

        $this->assertSame('Linnen abaya', $rows[1][1]);
        $this->assertSame('Luchtig en ruim.', $rows[1][6]);
    }
}
