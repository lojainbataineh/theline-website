<?php

namespace Tests\Feature\Shop;

use App\Shop\ShopSettings;
use App\Shop\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FEATURE-REVIEW item 2: the WhatsApp links open the shop's real number. */
class WhatsAppLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_extra_zero_after_the_country_code_is_removed(): void
    {
        $this->assertSame('https://wa.me/962798109090', WhatsApp::normalize('https://wa.me/9620798109090'));
        $this->assertSame('https://wa.me/962798109090', WhatsApp::normalize('https://wa.me/0798109090'));
        $this->assertSame('https://wa.me/962798109090', WhatsApp::normalize('https://wa.me/962798109090'));
        $this->assertSame('https://wa.me/962798109090?text=hi', WhatsApp::normalize('https://wa.me/+962 0798 109 090?text=hi'));
        $this->assertSame('https://example.com/x', WhatsApp::normalize('https://example.com/x'));
    }

    public function test_every_page_links_the_real_number(): void
    {
        $html = $this->get('/menu')->assertOk()->getContent();

        $this->assertStringContainsString('https://wa.me/962798109090', $html);
        $this->assertStringNotContainsString('wa.me/9620', $html);
    }

    public function test_a_wrong_number_saved_in_the_admin_is_put_right(): void
    {
        ShopSettings::setMany(['contact.whatsapp' => 'https://wa.me/9620798109090']);

        $this->assertSame('https://wa.me/962798109090', config('shop.contact.whatsapp'));
        $this->assertSame('https://wa.me/962798109090', ShopSettings::get('contact.whatsapp'));
    }
}
