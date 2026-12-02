<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MabkharaPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_opens_in_every_language(): void
    {
        foreach (['ar' => 'بخوركِ، بلا فحم.', 'en' => 'Your bakhoor, without charcoal.', 'nl' => 'Je bakhoor, zonder houtskool.'] as $locale => $title) {
            $this->get("/$locale/mabkharas")
                ->assertOk()
                ->assertSee($title)
                ->assertSee('images/mabkhara/round-accessories.jpg', false)
                ->assertSee('images/mabkhara/hex-white-black.jpg', false);
        }
    }

    public function test_it_lists_only_active_products_of_the_mabkhara_category(): void
    {
        $mabkharas = Category::factory()->create(['slug' => 'mabkharas', 'is_active' => true]);
        $abayas = Category::factory()->create(['slug' => 'abayas', 'is_active' => true]);
        Product::factory()->for($mabkharas)->create(['name' => 'Round Mabkhara Black', 'is_active' => true]);
        Product::factory()->for($mabkharas)->create(['name' => 'Hidden Mabkhara', 'is_active' => false]);
        Product::factory()->for($abayas)->create(['name' => 'Linen Abaya', 'is_active' => true]);

        $this->get('/en/mabkharas')
            ->assertOk()
            ->assertSee('Round Mabkhara Black')
            ->assertDontSee('Hidden Mabkhara')
            ->assertDontSee('Linen Abaya')
            ->assertSee(route('products.index', ['locale' => 'en', 'category' => 'mabkharas']), false);
    }

    public function test_without_products_it_says_they_are_coming(): void
    {
        $this->get('/en/mabkharas')->assertOk()->assertSee('Our mabkharas are on their way to the shop.');
    }

    public function test_the_home_page_tile_opens_the_mabkhara_page(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee(route('mabkharas', ['locale' => 'en']), false)
            ->assertSee('images/mabkhara/round-box.jpg', false)
            ->assertSee('Two models · round and hexagonal');
    }

    public function test_the_page_is_in_the_sitemap(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('/mabkharas', false);
    }

    public function test_the_menu_and_footer_link_to_the_page(): void
    {
        foreach (['ar' => 'المباخر', 'en' => 'Mabkharas', 'nl' => "Mabkhara's"] as $locale => $label) {
            $html = $this->get("/$locale/about")->assertOk()->getContent();
            $this->assertSame(3, substr_count($html, 'href="' . route('mabkharas', ['locale' => $locale]) . '"'), "desktop menu, mobile menu and footer in $locale");
            $this->assertStringContainsString(e($label), $html);
        }

        // The current page is marked in the menu.
        $this->get('/en/mabkharas')->assertOk()->assertSee('aria-current="page"', false);
    }
}
