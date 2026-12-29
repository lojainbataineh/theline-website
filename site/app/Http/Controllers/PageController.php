<?php

namespace App\Http\Controllers;

use App\Shop\Cart;
use App\Shop\Catalog;
use App\Shop\LegalText;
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
     * About: facts only (address, hours, what is on the menu, how to order); no ready-made about texts (BRIEF 8.2).
     */
    public function about(Catalog $catalog): View
    {
        return view('pages.about', ['sections' => $catalog->sections()]);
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
}
