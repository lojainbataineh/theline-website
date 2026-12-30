<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Enums\RatingStatus;
use App\Filament\Pages\Settings\AboutContent;
use App\Filament\Pages\Settings\LegalContent;
use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\OrderRatings\OrderRatingResource;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LoyaltyEntry;
use App\Models\Order;
use App\Models\OrderRating;
use App\Models\User;
use App\Shop\Loyalty\Points;
use App\Shop\ShopSettings;
use App\Shop\SiteContent;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The admin sections added after Karamish's app: «محتوى الموقع» (the site's texts), «فروعنا», ratings approved
 * before the site shows them, and the loyalty change log and customers' balances. Owner only, in the web admin and
 * the app's API.
 */
class SiteContentAndBranchesTest extends TestCase
{
    use RefreshDatabase;

    private function rating(int $stars = 5, ?string $comment = 'قهوة ممتازة', string $name = 'ليلى أحمد'): OrderRating
    {
        $order = Order::factory()->status(OrderStatus::Completed)->create(['customer_name' => $name]);

        return OrderRating::create(['order_id' => $order->id, 'customer_id' => $order->customer_id, 'stars' => $stars, 'comment' => $comment]);
    }

    public function test_the_site_keeps_its_own_wording_until_the_shop_writes_its_own(): void
    {
        $this->get('/about')->assertOk()->assertSee(__('pages.about.intro', [], 'ar'));

        Sanctum::actingAs(User::factory()->owner()->create());
        $this->getJson('/api/v1/settings/content_about')->assertOk()
            ->assertJsonPath('data.content.about.show_ratings', true)
            ->assertJsonPath('defaults', fn (array $d): bool => $d['content.about.intro.ar'] === __('pages.about.intro', [], 'ar'));

        $values = collect(AboutContent::keys())->mapWithKeys(fn (string $k): array => [$k => str_ends_with($k, 'show_ratings') ? true : ''])->all();
        $values['content.about.intro.ar'] = 'قهوة مختصة في قلب إربد منذ 2022.';
        $this->putJson('/api/v1/settings/content_about', Arr::undot($values))->assertOk();

        app()->setLocale('ar');
        $this->get('/about')->assertSee('قهوة مختصة في قلب إربد منذ 2022.')->assertDontSee(__('pages.about.intro', [], 'ar'));
        // English was left empty: the site's English wording stays.
        $this->assertSame(__('pages.about.intro', [], 'en'), SiteContent::text('about', 'intro', locale: 'en'));

        $values['content.about.intro.ar'] = str_repeat('أ', 601);
        $this->putJson('/api/v1/settings/content_about', Arr::undot($values))->assertUnprocessable();
    }

    public function test_the_boxes_open_filled_with_the_sites_text_and_saving_them_unchanged_keeps_it_automatic(): void
    {
        $owner = User::factory()->owner()->create();
        $defaults = SiteContent::defaults('about');

        $this->actingAs($owner, 'web');
        Livewire::test(AboutContent::class)->assertSet('data.content.about.headline.ar', $defaults['content.about.headline.ar']);

        Sanctum::actingAs($owner);
        $values = collect(AboutContent::keys())->mapWithKeys(fn (string $k): array => [$k => $defaults[$k] ?? true])->all();
        $values['content.about.kicker.ar'] = 'قهوة مختصة';
        $this->putJson('/api/v1/settings/content_about', Arr::undot($values))->assertOk();

        $this->assertSame('', ShopSettings::current()['content.about.headline.ar']);
        $this->assertSame('قهوة مختصة', ShopSettings::current()['content.about.kicker.ar']);
    }

    public function test_the_header_texts_and_branches_link_follow_the_settings(): void
    {
        $this->get('/menu')->assertSee(route('branches'), false)->assertSee(__('shop.nav_branches', [], 'ar'));

        ShopSettings::setMany(['content.header.branches_link' => false, 'content.header.nav_menu.ar' => 'قائمة الطعام']);

        $this->get('/menu')->assertDontSee('href="'.route('branches').'"', false)->assertSee('قائمة الطعام');
        $this->get('/branches')->assertOk();
    }

    public function test_the_branches_page_shows_the_shops_branch_and_hides_switched_off_ones(): void
    {
        $irbid = Branch::firstOrFail();
        $this->assertSame(config('shop.contact.address.ar'), $irbid->address_ar);
        $off = Branch::factory()->off()->create(['name_ar' => 'فرع مسكّر']);

        $this->get('/branches')->assertOk()->assertSee($irbid->name_ar)->assertDontSee($off->name_ar)
            ->assertSee(e($irbid->mapUrl()), false);
    }

    public function test_the_owner_manages_branches_from_the_app_and_staff_cannot(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create());
        $this->getJson('/api/v1/branches')->assertForbidden();

        Sanctum::actingAs(User::factory()->owner()->create());
        $id = $this->postJson('/api/v1/branches', ['name_ar' => 'فرع الجامعة', 'address_ar' => 'شارع الجامعة', 'phone' => '0790000000', 'map_url' => 'https://maps.app.goo.gl/abc123'])
            ->assertCreated()->assertJsonPath('data.active', true)->assertJsonPath('data.map_url', 'https://maps.app.goo.gl/abc123')->json('data.id');
        $this->postJson('/api/v1/branches', ['name_ar' => 'بدون عنوان'])->assertUnprocessable()->assertJsonValidationErrors('address_ar');
        $this->postJson('/api/v1/branches', ['name_ar' => 'x', 'address_ar' => 'y', 'map_url' => 'maps.google.com/x'])->assertJsonValidationErrors('map_url');
        $this->postJson('/api/v1/branches', ['name_ar' => 'x', 'address_ar' => 'y', 'map_url' => 'http://maps.google.com/x'])->assertJsonValidationErrors('map_url');

        $this->patchJson("/api/v1/branches/{$id}", ['name_ar' => 'فرع الجامعة الجديد', 'address_ar' => 'شارع الجامعة'])->assertOk()->assertJsonPath('data.name_ar', 'فرع الجامعة الجديد');
        $this->putJson("/api/v1/branches/{$id}/active", ['active' => false])->assertOk()->assertJsonPath('data.active', false);
        $this->getJson('/api/v1/branches')->assertJsonCount(2, 'data');
        $this->deleteJson("/api/v1/branches/{$id}")->assertOk();
        $this->assertDatabaseMissing('branches', ['id' => $id]);
    }

    public function test_only_approved_ratings_show_on_the_about_page_with_the_first_name(): void
    {
        $approved = $this->rating(5, 'أطيب لاتيه بإربد');
        $pending = $this->rating(4, 'بانتظار الموافقة هنا');
        $hidden = $this->rating(1, 'تقييم مخفي');
        $approved->moveTo(RatingStatus::Approved, null);
        $hidden->moveTo(RatingStatus::Hidden, null);

        $this->get('/about')->assertSee('أطيب لاتيه بإربد')->assertSee('ليلى')->assertDontSee('ليلى أحمد')
            ->assertDontSee('بانتظار الموافقة هنا')->assertDontSee('تقييم مخفي')
            ->assertDontSee($approved->order->customer_phone);

        ShopSettings::set('content.about.show_ratings', false);
        $this->get('/about')->assertDontSee('أطيب لاتيه بإربد');
        $this->assertSame(RatingStatus::Pending, $pending->fresh()->status);
    }

    public function test_the_owner_approves_and_hides_ratings_in_the_app_with_counts_per_tab(): void
    {
        $a = $this->rating();
        $this->rating(3);
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner);

        $this->getJson('/api/v1/ratings')->assertOk()
            ->assertJsonPath('counts', ['all' => 2, 'pending' => 2, 'approved' => 0, 'hidden' => 0])
            ->assertJsonPath('data.0.status', 'pending');

        $this->putJson("/api/v1/ratings/{$a->id}/status", ['status' => 'approved'])->assertOk()
            ->assertJsonPath('data.status', 'approved')->assertJsonPath('counts.approved', 1);
        $this->assertSame($owner->id, $a->fresh()->status_by);
        $this->getJson('/api/v1/ratings?status=approved')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $a->id);
        $this->putJson("/api/v1/ratings/{$a->id}/status", ['status' => 'nope'])->assertUnprocessable();

        Sanctum::actingAs(User::factory()->staff()->create());
        $this->putJson("/api/v1/ratings/{$a->id}/status", ['status' => 'hidden'])->assertForbidden();
    }

    public function test_the_web_admin_has_the_new_pages_for_the_owner_only(): void
    {
        Filament::setCurrentPanel('admin');
        $this->rating(5, 'رائع');

        $this->actingAs(User::factory()->owner()->create());
        $this->get(OrderRatingResource::getUrl('index'))->assertOk()
            ->assertSee(__('admin.rating.tabs.pending', [], 'ar'))->assertSee(__('admin.rating.approve', [], 'ar'));
        $this->get(BranchResource::getUrl('index'))->assertOk()->assertSee(Branch::first()->name_ar);
        $this->get(AboutContent::getUrl())->assertOk()->assertSee(__('admin.content.fields.about.intro', [], 'ar'));

        $this->actingAs(User::factory()->staff()->create());
        $this->get(BranchResource::getUrl('index'))->assertForbidden();
        $this->get(AboutContent::getUrl())->assertForbidden();
    }

    public function test_the_loyalty_change_log_and_customers_balances(): void
    {
        $owner = User::factory()->owner()->create(['manage_loyalty' => true]);
        $rich = Customer::factory()->create(['name' => 'سامر']);
        $poor = Customer::factory()->create(['name' => 'رنا']);
        Points::adjust($rich, 30, 'تعويض عن طلب متأخر', $owner, (string) Str::uuid());
        Points::adjust($poor, 5, 'هدية', $owner, (string) Str::uuid());

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/loyalty/adjustments')->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('data.0.reason', 'هدية')->assertJsonPath('data.0.by', $owner->name);
        $this->getJson('/api/v1/loyalty/balances')->assertOk()
            ->assertJsonPath('data.0.name', 'سامر')->assertJsonPath('data.0.balance', 30)->assertJsonPath('data.1.balance', 5);
        $this->getJson('/api/v1/loyalty/balances?'.http_build_query(['q' => 'رنا']))->assertJsonCount(1, 'data');
        $this->assertSame(2, LoyaltyEntry::count());
    }

    public function test_the_owner_edits_the_terms_and_an_untouched_box_stays_automatic(): void
    {
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner);
        $defaults = $this->getJson('/api/v1/settings/content_legal')->assertOk()->json('defaults');
        $this->assertStringContainsString('{#refunds}', $defaults['content.legal.terms.ar']);
        $this->assertStringContainsString('{COMPLAINT_TIME}', $defaults['content.legal.refunds.ar']);

        // Sent back untouched: nothing changes, the version stays.
        $version = config('shop.legal.terms_version');
        $this->putJson('/api/v1/settings/content_legal', ['content' => ['legal' => [
            'terms' => ['ar' => $defaults['content.legal.terms.ar'], 'en' => $defaults['content.legal.terms.en']],
            'privacy' => ['ar' => $defaults['content.legal.privacy.ar'], 'en' => $defaults['content.legal.privacy.en']],
        ]]])->assertOk()->assertJsonPath('data.content.legal.terms.ar', '');
        $this->assertSame($version, config('shop.legal.terms_version'));

        $own = str_replace('{#refunds}', '{#refunds}'."\n".'- نقطة كتبها المحل بنفسه.', $defaults['content.legal.terms.ar']);
        $this->putJson('/api/v1/settings/content_legal', ['content' => ['legal' => [
            'terms' => ['ar' => $own, 'en' => ''],
            'privacy' => ['ar' => '', 'en' => ''],
        ]]])->assertOk();
        $this->assertSame(now()->toDateString(), config('shop.legal.terms_version'));

        app()->setLocale('ar');
        $this->get('/terms')->assertOk()->assertSee('نقطة كتبها المحل بنفسه.')
            ->assertSee('id="refunds"', false)->assertSee('legal-key', false);
        $this->get('/privacy')->assertOk()->assertSee(__('legal.privacy.intro', [], 'ar'));

        Filament::setCurrentPanel('admin');
        $this->actingAs($owner, 'web')->get(LegalContent::getUrl())->assertOk();
        Livewire::test(LegalContent::class)
            ->assertSet('data.content.legal.terms.ar', trim($own))
            ->assertSet('data.content.legal.privacy.ar', $defaults['content.legal.privacy.ar']);
        $this->actingAs(User::factory()->staff()->create(), 'web')->get(LegalContent::getUrl())->assertForbidden();
    }
}
