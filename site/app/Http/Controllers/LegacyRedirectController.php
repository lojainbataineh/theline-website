<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

/**
 * Old Baianati Platform links that have no page of their own on the new site (BRIEF §2), redirected permanently.
 */
class LegacyRedirectController extends Controller
{
    /**
     * /product/{slug} opens the item sheet on the menu (the platform also opens items in a sheet from the menu).
     */
    public function product(string $slug): RedirectResponse
    {
        $product = Product::where('slug', $slug)->first();

        if (! $product || ! $product->isOrderable()) {
            return redirect()->route('menu', status: 301);
        }

        // An item on no menu section (#1 Latte) still opens its sheet, as its platform page could be ordered from
        $section = $product->listed_on_menu && $product->category_id ? '#cat-'.$product->category_id : '';

        return redirect()->to(route('menu', ['item' => $product->id]).$section, 301);
    }

    /**
     * /categories/{id} opens the menu at that section.
     */
    public function category(int $category): RedirectResponse
    {
        $visible = Category::whereKey($category)->where('visible', true)->exists();

        return redirect()->to(route('menu').($visible ? '#cat-'.$category : ''), 301);
    }
}
