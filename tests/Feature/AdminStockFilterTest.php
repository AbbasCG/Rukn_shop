<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStockFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.order_notifications.low_stock_threshold' => 5]);
        $this->admin = User::factory()->create(['role' => 'admin']);

        $category = Category::factory()->create();
        foreach (['Plenty Abaya' => 12, 'Edge Abaya' => 5, 'Few Abaya' => 2, 'Gone Abaya' => 0] as $name => $stock) {
            Product::factory()->for($category)->create(['name' => $name, 'stock' => $stock, 'is_active' => true]);
        }
    }

    private function names(?string $stock): array
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.products.index', array_filter(['locale' => 'en', 'stock' => $stock])))
            ->assertOk()
            ->getContent();

        return collect(['Plenty Abaya', 'Edge Abaya', 'Few Abaya', 'Gone Abaya'])
            ->filter(fn ($name) => str_contains($html, $name))
            ->values()
            ->all();
    }

    public function test_without_a_stock_filter_all_products_are_listed(): void
    {
        $this->assertSame(['Plenty Abaya', 'Edge Abaya', 'Few Abaya', 'Gone Abaya'], $this->names(null));
    }

    public function test_in_stock_starts_at_the_low_stock_threshold(): void
    {
        $this->assertSame(['Plenty Abaya', 'Edge Abaya'], $this->names('in_stock'));
    }

    public function test_low_stock_is_below_the_threshold_but_not_sold_out(): void
    {
        $this->assertSame(['Few Abaya'], $this->names('low'));
    }

    public function test_out_of_stock_lists_only_sold_out_products(): void
    {
        $this->assertSame(['Gone Abaya'], $this->names('out'));
    }

    public function test_the_threshold_follows_the_shop_setting(): void
    {
        config(['shop.order_notifications.low_stock_threshold' => 3]);

        $this->assertSame(['Few Abaya'], $this->names('low'));
        $this->assertSame(['Plenty Abaya', 'Edge Abaya'], $this->names('in_stock'));
    }

    public function test_unknown_stock_value_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.products.index', ['locale' => 'en', 'stock' => 'banana']))
            ->assertSessionHasErrors('stock');
    }

    public function test_the_filter_select_keeps_the_chosen_value(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.products.index', ['locale' => 'en', 'stock' => 'low']))
            ->assertOk()
            ->assertSee('<option value="low" selected', false);
    }
}
