<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\ProductSpreadsheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ProductSpreadsheetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $abayas;

    private Product $mabkhara;

    private Product $abaya;

    private ProductVariant $v54;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->abayas = Category::factory()->create(['name' => 'Abaya', 'slug' => 'abaya', 'name_translations' => ['nl' => "Abaya's", 'ar' => 'عبايات']]);
        $this->mabkhara = Product::factory()->for($this->abayas)->create(['name' => 'Gold Mabkhara', 'price' => 30, 'stock' => 5, 'is_active' => true, 'short_description' => 'Gold']);
        $this->abaya = Product::factory()->for($this->abayas)->create(['name' => 'Black Abaya', 'price' => 80, 'stock' => 3, 'is_active' => true, 'size_system' => 'lengths', 'sizes' => ['54']]);
        $this->v54 = ProductVariant::create(['product_id' => $this->abaya->id, 'size' => '54', 'stock' => 3]);
    }

    /** Write an .xlsx with the given sheets: name => [header row, rows...]. */
    private function xlsx(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'test-') . '.xlsx';
        $writer = new Writer();
        $writer->openToFile($path);
        $first = true;
        foreach ($sheets as $name => $rows) {
            $sheet = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName($name);
            $first = false;
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }
        }
        $writer->close();

        return $path;
    }

    private function upload(string $path)
    {
        return $this->actingAs($this->admin)->post('/en/admin/products-excel', [
            'file' => new UploadedFile($path, 'products.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ]);
    }

    public function test_ai_maps_a_file_with_another_layout_once_per_file(): void
    {
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.daily_limit' => 60]);
        $fake = new \Tests\Support\FakeAi(['import' => [
            'products_sheet' => 'Leverancier',
            'products_columns' => [
                ['from' => 'artikel', 'to' => 'name'], ['from' => 'groep', 'to' => 'category'],
                ['from' => 'verkoopprijs', 'to' => 'price'], ['from' => 'voorraad', 'to' => 'stock'],
                ['from' => 'inkoopprijs', 'to' => 'price'], // a second column for price is ignored
            ],
            'variants_sheet' => '',
            'variants_columns' => [],
        ]]);
        $this->app->instance(\App\Support\Ai\Ai::class, $fake);

        $path = $this->xlsx(['Leverancier' => [
            ['Artikel', 'Groep', 'Verkoopprijs', 'Inkoopprijs', 'Voorraad'],
            ['Linnen abaya', 'Abaya', '89,00', '30', 4],
        ]]);
        $this->upload($path)->assertRedirect();

        $this->actingAs($this->admin)->get('/en/admin/products-excel/preview')->assertOk()
            ->assertSee('AI matched its columns')->assertSee('Linnen abaya');
        $this->actingAs($this->admin)->post('/en/admin/products-excel/apply')->assertRedirect();

        $product = Product::where('name', 'Linnen abaya')->sole();
        $this->assertSame(89.0, (float) $product->price);
        $this->assertSame(4, (int) $product->stock);
        $this->assertCount(1, $fake->calls, 'preview and apply share one AI answer');
        $this->assertStringContainsString('inkoopprijs', $fake->prompt('import'));
    }

    public function test_our_own_layout_never_asks_the_ai(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        $fake = new \Tests\Support\FakeAi([]);
        $this->app->instance(\App\Support\Ai\Ai::class, $fake);

        $this->upload($this->xlsx(['Products' => [ProductSpreadsheet::PRODUCT_COLUMNS, [$this->mabkhara->id, 'Gold Mabkhara', 'Abaya', 31, 5, 'yes', 'Gold', '', '', '']]]));
        $this->actingAs($this->admin)->get('/en/admin/products-excel/preview')->assertOk();
        $this->assertSame([], $fake->calls);
    }

    public function test_export_has_every_product_and_variant(): void
    {
        $response = $this->actingAs($this->admin)->get('/en/admin/products-excel/download')->assertOk();
        $reader = new Reader();
        $reader->open($response->baseResponse->getFile()->getPathname());
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $sheets[$sheet->getName()][] = $row->toArray();
            }
        }
        $reader->close();

        $this->assertSame(ProductSpreadsheet::PRODUCT_COLUMNS, $sheets['Products'][0]);
        $this->assertSame('Gold Mabkhara', $sheets['Products'][1][1]);
        $this->assertSame('Abaya', $sheets['Products'][1][2]);
        $this->assertEquals(30, $sheets['Products'][1][3]);
        $this->assertSame($this->v54->id, $sheets['Variants'][1][0]);
        $this->assertSame('54', $sheets['Variants'][1][3]);
    }

    public function test_round_trip_preview_then_apply(): void
    {
        $file = $this->xlsx([
            'Products' => [
                ProductSpreadsheet::PRODUCT_COLUMNS,
                [$this->mabkhara->id, 'Gold Mabkhara', 'Abaya', '34,95', 9, 'yes', 'Gold', '', '', ''],   // price + stock
                [$this->abaya->id, 'Black Abaya', "Abaya's", 80, 99, 'no', '', '', '', ''],               // hidden; stock ignored (variants)
                ['', 'Silver Mabkhara', 'abaya', 25, 4, 'yes', 'Silver', '', 'https://cdn.example.com/s.jpg', ''],
                ['', 'Rose Abaya', 'عبايات', 70, 2, 'yes', '', '', '', ''],                             // no photo: hidden
            ],
            'Variants' => [
                ProductSpreadsheet::VARIANT_COLUMNS,
                [$this->v54->id, $this->abaya->id, 'Black Abaya', '54', '', 7, '85.50'],
            ],
        ]);

        $this->upload($file)->assertRedirect(route('admin.products-excel.preview', ['locale' => 'en']));
        $this->actingAs($this->admin)->get('/en/admin/products-excel/preview')->assertOk()
            ->assertSee('Check the changes')->assertSee('Silver Mabkhara')->assertSee('34.95')
            ->assertSee('"Rose Abaya" has no image_url and is created hidden.')
            ->assertSee('Save these changes');

        // Nothing saved yet.
        $this->assertEquals(30, (float) $this->mabkhara->fresh()->price);
        $this->assertSame(2, Product::count());

        $this->actingAs($this->admin)->post('/en/admin/products-excel/apply')->assertRedirect()
            ->assertSessionHas('success', 'Saved: 2 new, 2 changed products, 1 sizes/colours.');

        $this->assertEquals(34.95, (float) $this->mabkhara->fresh()->price);
        $this->assertSame(9, (int) $this->mabkhara->fresh()->stock);
        $this->assertNotNull($this->mabkhara->fresh()->regular_price_raised_at);   // 30-day rule bookkeeping
        $this->assertFalse((bool) $this->abaya->fresh()->is_active);
        $this->assertSame(7, (int) $this->abaya->fresh()->stock);                  // sum of the variants, not 99
        $this->assertEquals(85.5, (float) $this->v54->fresh()->price);

        $silver = Product::where('name', 'Silver Mabkhara')->sole();
        $this->assertTrue((bool) $silver->is_active);
        $this->assertSame('https://cdn.example.com/s.jpg', $silver->image_url);
        $this->assertSame('silver-mabkhara', $silver->slug);
        $this->assertFalse((bool) Product::where('name', 'Rose Abaya')->sole()->is_active);
    }

    public function test_an_unchanged_internal_image_path_is_accepted(): void
    {
        $this->mabkhara->update(['image_url' => 'storage/images/products/gold.jpg']);

        $this->upload($this->xlsx(['Products' => [
            ProductSpreadsheet::PRODUCT_COLUMNS,
            [$this->mabkhara->id, 'Gold Mabkhara', 'Abaya', 31, 5, 'yes', 'Gold', '', 'storage/images/products/gold.jpg', ''],
        ]]));

        $this->actingAs($this->admin)->get('/en/admin/products-excel/preview')->assertDontSee('is not a web link')->assertSee('Save these changes');
    }

    public function test_any_error_blocks_everything(): void
    {
        $file = $this->xlsx(['Products' => [
            ProductSpreadsheet::PRODUCT_COLUMNS,
            [$this->mabkhara->id, 'Gold Mabkhara', 'Abaya', 40, 5, 'yes', '', '', '', ''],   // a fine change
            [99999, 'Ghost', 'Abaya', 10, 1, 'yes', '', '', '', ''],
            ['', 'No Category', 'Shoes', 10, 1, 'yes', '', '', '', ''],
            ['', 'No Price', 'Abaya', '', 1, 'yes', '', '', '', ''],
            [$this->mabkhara->id, '', '', 'abc', -1, 'maybe', '', '', 'not-a-link', ''],
        ]]);

        $this->upload($file);
        $page = $this->actingAs($this->admin)->get('/en/admin/products-excel/preview')->assertOk()
            ->assertSee('Products, row 3: there is no product with id 99999')
            ->assertSee('unknown category &quot;Shoes&quot;', false)
            ->assertSee('a new product needs a price')
            ->assertSee('price &quot;abc&quot; is not a valid number', false)
            ->assertDontSee('Save these changes');

        $this->actingAs($this->admin)->post('/en/admin/products-excel/apply')->assertRedirect(route('admin.products-excel.preview', ['locale' => 'en']));
        $this->assertEquals(30, (float) $this->mabkhara->fresh()->price);           // not even the fine row
        $this->assertSame(2, Product::count());
    }

    public function test_restocking_through_excel_sends_back_in_stock_emails(): void
    {
        $this->mabkhara->update(['stock' => 0]);
        $this->postJson("/en/products/{$this->mabkhara->slug}/notify", ['email' => 'wait@example.com'])->assertOk();

        $this->upload($this->xlsx(['Products' => [
            ProductSpreadsheet::PRODUCT_COLUMNS,
            [$this->mabkhara->id, '', '', '', 6, '', null, null, '', ''],
        ]]));
        $this->actingAs($this->admin)->post('/en/admin/products-excel/apply');

        Mail::assertQueued(\App\Mail\BackInStock::class, fn ($m) => $m->hasTo('wait@example.com'));
    }

    public function test_wrong_files_and_access(): void
    {
        $this->actingAs($this->admin)->get('/en/admin/products-excel')->assertOk()->assertSee('Products in Excel');
        $this->actingAs($this->admin)->get('/en/admin/products')->assertSee('Excel import / export');

        $this->upload($this->xlsx(['Something' => [['a'], ['b']]]));
        $this->actingAs($this->admin)->get('/en/admin/products-excel/preview')->assertSee('The file has no &quot;Products&quot; sheet.', false);

        $this->actingAs($this->admin)->post('/en/admin/products-excel', [
            'file' => UploadedFile::fake()->create('evil.php', 1, 'text/x-php'),
        ])->assertSessionHasErrors('file');

        $this->actingAs(User::factory()->create())->get('/en/admin/products-excel/download')->assertForbidden();
        $this->actingAs($this->admin)->get('/ar/admin/products-excel')->assertSee('المنتجات في Excel');
    }
}
