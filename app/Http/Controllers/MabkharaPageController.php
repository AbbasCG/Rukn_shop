<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

/**
 * The mabkhara landing page: the two models, what is in the box, how to use
 * it, and the products of the "mabkharas" category.
 */
class MabkharaPageController extends Controller
{
    public const CATEGORY_SLUG = 'mabkharas';

    public function show()
    {
        $category = Category::where('slug', self::CATEGORY_SLUG)->where('is_active', true)->first();

        $products = $category
            ? Product::where('is_active', true)
                ->where('category_id', $category->id)
                ->with(['category', 'images', 'variants'])
                ->latest()
                ->get()
            : collect();

        return view('pages.mabkharas', compact('category', 'products'));
    }
}
