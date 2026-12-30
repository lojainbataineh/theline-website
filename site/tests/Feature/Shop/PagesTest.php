<?php

namespace Tests\Feature\Shop;

use App\Livewire\ContactForm;
use App\Models\ContactMessage;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Shop\Story;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function pages(): array
    {
        return [
            'home' => ['/home', 'منورنا', 'Welcome in'],
            'menu' => ['/menu', 'قائمة المنتجات', 'Product list'],
            'checkout' => ['/checkout', 'سلة التسوق', 'Shopping Cart'],
            'about' => ['/about', 'عن ذا لاين', 'About The Line'],
            'contact' => ['/contact', 'نحن هنا لمساعدتك. تواصل معنا في أي وقت.', 'We are here to help. Reach out anytime.'],
            'terms' => ['/terms', 'الإلغاء والاسترجاع', 'Cancellations and refunds'],
            'refunds' => ['/refund-policy', 'سياسة الإلغاء والاسترجاع', 'Cancellation and refund policy'],
            'privacy' => ['/privacy', 'ملفات الارتباط (Cookies)', 'Cookies and browser storage'],
        ];
    }

    #[DataProvider('pages')]
    public function test_every_page_loads_in_arabic_and_english(string $path, string $arabic, string $english): void
    {
        $this->get($path)->assertOk()->assertSee('<html lang="ar" dir="rtl"', false)->assertSee($arabic);

        $this->get('/locale/en?redirect='.$path)->assertRedirect($path);
        $this->get($path)->assertOk()->assertSee('<html lang="en" dir="ltr"', false)->assertSee($english);
    }

    /** FEATURE-REVIEW item 5: the privacy page says what the site keeps, under Jordan's data protection law. */
    public function test_the_privacy_page_follows_the_data_protection_law(): void
    {
        $this->get('/privacy')->assertOk()
            ->assertSee('رقم 24 لسنة 2023')
            ->assertSee(__('legal.updated'))
            ->assertDontSee('تحليل حركة الموقع'); // the old template claimed analytics the site does not use
    }

    public function test_the_legal_pages_use_the_shops_real_email(): void
    {
        $this->get('/terms')->assertSee('thelinecoffeehouse@gmail.com')->assertDontSee('info@thelinecoffeehouse.com');
        $this->get('/privacy')->assertSee('0798109090');
    }

    public function test_the_home_page_renders_the_story_from_scenes_json(): void
    {
        $scenes = json_decode(file_get_contents(config('shop.story.path')), true)['scenes'];

        $response = $this->get('/home')->assertOk();

        foreach ($scenes as $scene) {
            $response->assertSee('\\u0022id\\u0022:\\u0022'.$scene['id'].'\\u0022', false);
        }
        $story = app(Story::class)->config();
        $this->assertCount(count($scenes), $story['scenes']);
        $reveal = $story['scenes'][0]['reveal'];
        $this->assertSame('reveal', $story['scenes'][0]['layout']);
        $this->assertStringEndsWith('/story/img/scene/option-c/roast.webp', $reveal['intro']['roast']);
        $this->assertSame([87, 84, 81, 85], array_column($reveal['chapters'], 'product'));
        $this->assertCount(count($reveal['chapters']), $reveal['stops']);
        $this->assertStringEndsWith('/story/img/scene/option-c/drink0.webp', $reveal['chapters'][0]['drink']);
    }

    public function test_the_stage_drops_a_chapter_whose_item_is_unavailable(): void
    {
        Product::query()->whereKey(84)->update(['available' => false]);

        $reveal = app(Story::class)->config()['scenes'][0]['reveal'];

        $this->assertSame([87, 81, 85], array_column($reveal['chapters'], 'product'));
        $this->assertSame([0.37, 0.69, 0.85], $reveal['stops']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function oldLinks(): array
    {
        return [
            'all categories' => ['/categories', '/menu'],
            'one category' => ['/categories/9', '/menu#cat-9'],
            'branches' => ['/manage-branches', '/contact'],
            'a product' => ['/product/'.'unknown-item', '/menu'],
        ];
    }

    #[DataProvider('oldLinks')]
    public function test_old_platform_links_keep_working(string $from, string $to): void
    {
        $this->get($from)->assertMovedPermanently()->assertRedirect($to);
    }

    public function test_a_product_link_opens_its_item_on_the_menu(): void
    {
        $this->get('/product/'.Product::find(71)->slug)->assertRedirect('/menu?item=71#cat-'.Product::find(71)->category_id);
    }

    public function test_the_root_keeps_the_qr_query_and_starts_the_table_session(): void
    {
        $this->get('/?table=TABLE%207&source=qr')->assertRedirect('/home?source=qr&table=TABLE%207');

        $this->get('/menu')
            ->assertOk()
            ->assertSee('طاولة 7 (#7)')
            ->assertSee(__('shop.call_waiter'))
            ->assertSee('data-open-on-load', false);

        // The people count is asked once per scan
        $this->get('/menu')->assertDontSee('data-open-on-load', false);
    }

    public function test_table_codes_match_loosely(): void
    {
        foreach (['TABLE 7', 'table-7', 'Table_7', '7'] as $code) {
            $this->assertSame(7, SalesUnit::findByCode($code)?->number, $code);
        }
        $this->assertNull(SalesUnit::findByCode('TABLE 23'));
    }

    public function test_the_order_channel_link_remembers_pickup(): void
    {
        $this->get('/order/pickup')->assertRedirect('/menu');
        $this->assertSame('pickup', session('checkout.method'));
    }

    public function test_the_contact_form_saves_a_message(): void
    {
        $form = Livewire::test(ContactForm::class);
        $this->travel(5)->seconds(); // a person takes a few seconds to fill the form (spam guard)

        $form
            ->call('send')
            ->assertHasErrors(['firstName', 'lastName', 'email', 'message'])
            ->set('firstName', 'Test')
            ->set('lastName', 'Guest')
            ->set('email', 'guest@example.com')
            ->set('message', 'Do you open on Fridays?')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $this->assertDatabaseHas(ContactMessage::class, ['email' => 'guest@example.com']);
    }

    /** FEATURE-REVIEW item 8: spam is answered as sent and never saved. */
    public function test_the_contact_form_drops_spam_quietly(): void
    {
        $fill = fn ($form) => $form->set('firstName', 'Bot')->set('lastName', 'Bot')->set('email', 'bot@example.com');

        // the hidden field filled
        $form = $fill(Livewire::test(ContactForm::class))->set('message', 'Hello there')->set('website', 'spam.example');
        $this->travel(5)->seconds();
        $form->call('send')->assertHasNoErrors()->assertSet('sent', true);

        // sent at once
        $fill(Livewire::test(ContactForm::class))->set('message', 'Hello there')->call('send')->assertSet('sent', true);

        // three links
        $form = $fill(Livewire::test(ContactForm::class))->set('message', 'SEO https://a.example https://b.example www.c.example');
        $this->travel(5)->seconds();
        $form->call('send')->assertSet('sent', true);

        $this->assertDatabaseCount(ContactMessage::class, 0);
    }
}
