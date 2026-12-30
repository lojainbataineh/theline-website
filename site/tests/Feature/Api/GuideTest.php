<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Shop\UserGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * «دليل الاستخدام»: the app gets a signed link to the reader's guide; the page and its screenshots open only with
 * a valid signature, and staff never reach the owner's guide.
 */
class GuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_link_needs_a_team_sign_in(): void
    {
        $this->getJson('/api/v1/guide-link')->assertUnauthorized();
    }

    public function test_the_owner_gets_the_owner_guide_in_the_asked_language(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);

        $response = $this->getJson('/api/v1/guide-link?lang=en')->assertOk()->assertJson(['guide' => 'owner']);

        $this->assertStringContainsString('/guide/owner?', $response->json('url'));
        $this->assertStringContainsString('lang=en', $response->json('url'));
        $this->assertStringContainsString('signature=', $response->json('url'));
    }

    public function test_staff_get_the_staff_guide(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $response = $this->getJson('/api/v1/guide-link?lang=ar')->assertOk()->assertJson(['guide' => 'staff']);

        $this->assertStringContainsString('who=staff', $response->json('url'));
    }

    public function test_an_unknown_language_is_refused(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $this->getJson('/api/v1/guide-link?lang=fr')->assertUnprocessable();
    }

    public function test_the_signed_page_shows_the_guide_with_its_screenshots_and_the_credit_line(): void
    {
        $html = $this->get(UserGuide::link('owner', 'ar', 'owner'))->assertOk()->getContent();

        $this->assertStringContainsString('دليل صاحب المحل', $html);
        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('/guide/images/admin-dashboard-ar.jpg?', $html);
        // The owner can switch to the team's guide.
        $this->assertStringContainsString('/guide/staff?', $html);
        $this->assertSame(1, substr_count($html, 'data-powered-by'));
        $this->assertStringContainsString('https://baianati.com', $html);
    }

    public function test_the_english_staff_guide_is_left_to_right_without_tabs(): void
    {
        $html = $this->get(UserGuide::link('staff', 'en', 'staff'))->assertOk()->getContent();

        $this->assertStringContainsString('dir="ltr"', $html);
        $this->assertStringContainsString('Shop team guide', $html);
        $this->assertStringNotContainsString('/guide/owner?', $html);
    }

    public function test_the_page_refuses_a_missing_or_changed_signature(): void
    {
        $this->get('/guide/owner?lang=ar&who=owner')->assertForbidden();

        $link = str_replace('who=staff', 'who=owner', UserGuide::link('staff', 'ar', 'staff'));
        $this->get($link)->assertForbidden();
    }

    public function test_a_staff_link_never_opens_the_owner_guide(): void
    {
        $this->get(UserGuide::link('owner', 'ar', 'staff'))->assertForbidden();
    }

    public function test_an_expired_link_is_refused(): void
    {
        $link = UserGuide::link('staff', 'ar', 'staff');
        $this->travel(UserGuide::LINK_MINUTES + 1)->minutes();

        $this->get($link)->assertForbidden();
    }

    public function test_screenshots_need_a_signature_and_a_known_file(): void
    {
        $html = $this->get(UserGuide::link('staff', 'ar', 'staff'))->getContent();
        preg_match('#src="([^"]+/guide/images/[^"]+)"#', $html, $m);

        $this->get(html_entity_decode($m[1]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get('/guide/images/app-orders-ar.jpg')->assertForbidden();
        $this->assertNull(UserGuide::imagePath('../.env'));
        $this->assertNull(UserGuide::imagePath('missing.jpg'));
    }

    public function test_the_site_copy_matches_the_guides_in_docs(): void
    {
        $docs = base_path('../docs/user-guide');
        if (! is_dir($docs)) {
            $this->markTestSkipped('docs/ is not deployed with the site.');
        }

        foreach (UserGuide::LANGUAGES as $lang) {
            foreach (UserGuide::GUIDES as $guide) {
                $this->assertFileEquals("{$docs}/{$lang}/{$guide}.md", UserGuide::path($guide, $lang), "Run docs/tools/make-user-guides.py ({$lang}/{$guide})");
            }
        }
    }

    public function test_every_guide_renders_without_stray_markdown(): void
    {
        foreach (UserGuide::LANGUAGES as $lang) {
            foreach (UserGuide::GUIDES as $guide) {
                $html = UserGuide::render($guide, $lang)['html'];

                $this->assertStringNotContainsString('**', $html, "Bold that did not open ({$lang}/{$guide}): put a letter that touches ** inside it");
                $this->assertStringNotContainsString('../images/', $html, "An image that was not turned into a signed link ({$lang}/{$guide})");
            }
        }
    }
}
