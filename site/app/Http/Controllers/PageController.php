<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\OrderRating;
use App\Shop\Cart;
use App\Shop\Catalog;
use App\Shop\LegalText;
use App\Shop\SiteContent;
use App\Shop\Story;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    /**
     * Home: the scroll story from data/scenes.json, then the menu teaser.
     */
    public function home(Catalog $catalog, Story $story, Cart $cart): View
    {
        return view('pages.home', [
            'story' => $story->config(),
            'sections' => $catalog->sections(),
            'catalog' => $catalog->forScript(),
            'cartState' => $cart->state(),
        ]);
    }

    /**
     * Menu: every category as a section on one page (Baianati Platform's /menu UX).
     */
    public function menu(Catalog $catalog, Cart $cart): View
    {
        return view('pages.menu', [
            'sections' => $catalog->sections(),
            'offers' => $catalog->offers(),
            'catalog' => $catalog->forScript(),
            'cartState' => $cart->state(),
            'plainQty' => $cart->plainQtyByProduct(),
            'qty' => $cart->qtyByProduct(),
        ]);
    }

    /**
     * About: facts (address, hours, what is on the menu, how to order) with the shop's own texts (SiteContent), and
     * the latest approved ratings when the shop shows them.
     */
    public function about(Catalog $catalog): View
    {
        $ratings = SiteContent::on('about', 'show_ratings')
            ? OrderRating::approved()->with('order:id,customer_name')->latest('id')->limit(6)->get()
            : collect();

        return view('pages.about', ['sections' => $catalog->sections(), 'ratings' => $ratings]);
    }

    /**
     * «فروعنا»: the branches the shop shows, in its order.
     */
    public function branches(): View
    {
        return view('pages.branches', ['branches' => Branch::onSite()->get()]);
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function terms(): View
    {
        return view('pages.terms', ['legal' => LegalText::page('terms')]);
    }

    public function privacy(): View
    {
        return view('pages.privacy', ['legal' => LegalText::page('privacy')]);
    }

    /**
     * «سياسة الإلغاء والاسترجاع»: part of the terms, on a page of its own so the item sheet and checkout can link it.
     */
    public function refunds(): View
    {
        return view('pages.refunds', ['legal' => LegalText::page('refunds')]);
    }
}
