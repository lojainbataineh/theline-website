<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Enums\RatingStatus;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Filament\Resources\OrderRatings\OrderRatingResource;
use App\Filament\Resources\OrderRatings\Pages\ManageOrderRatings;
use App\Http\Controllers\PageController;
use App\Livewire\OrderTracker;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderRating;
use App\Models\SalesUnit;
use App\Models\User;
use App\Models\WaiterCall;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Ratings and customers' messages for the owner: an approved rating shows on «نبذة عنا» at once and a hidden one is
 * gone at once, the lists' order, the replied state with its WhatsApp and email links, and the side menu's counts
 * per role.
 */
class RatingsAndMessagesTest extends TestCase
{
    use RefreshDatabase;

    private function rating(int $stars = 5, ?string $comment = null, string $name = 'Lina Haddad'): OrderRating
    {
        $order = Order::factory()->status(OrderStatus::Completed)->create(['customer_id' => Customer::factory()->create(['name' => $name])->id]);

        return OrderRating::create(['order_id' => $order->id, 'customer_id' => $order->customer_id, 'stars' => $stars, 'comment' => $comment]);
    }

    public function test_a_rating_goes_from_the_customer_to_the_about_page_through_the_app_and_back(): void
    {
        // The customer rates a completed order
        $order = Order::factory()->status(OrderStatus::Completed)->create(['customer_id' => Customer::factory()->create(['name' => 'Lina Haddad'])->id]);
        session(['customer_id' => $order->customer_id]);
        Livewire::test(OrderTracker::class, ['order' => $order])->set('stars', 5)->set('comment', 'Best flat white in town')->call('rate')->assertHasNoErrors();
        $rating = OrderRating::firstOrFail();

        // Waiting: not on the site
        $this->get('/about')->assertOk()->assertDontSee('Best flat white in town');

        // Approved in the app: on the site at once, first name only
        Sanctum::actingAs(User::factory()->owner()->create());
        $this->putJson("/api/v1/ratings/{$rating->id}/status", ['status' => 'approved'])->assertOk()->assertJsonPath('data.status', 'approved');
        $this->get('/about')->assertOk()->assertSee('Best flat white in town')->assertSee('Lina')->assertDontSee('Haddad');

        // Hidden in the app: gone at once
        $this->putJson("/api/v1/ratings/{$rating->id}/status", ['status' => 'hidden'])->assertOk();
        $this->get('/about')->assertOk()->assertDontSee('Best flat white in town');
    }

    public function test_the_web_admin_approves_and_hides_a_rating_on_the_about_page(): void
    {
        Filament::setCurrentPanel('admin');
        $rating = $this->rating(4, 'Calm place to work');
        $this->actingAs(User::factory()->owner()->create());

        Livewire::test(ManageOrderRatings::class)->callTableAction('approve', $rating);
        $this->assertSame(RatingStatus::Approved, $rating->refresh()->status);
        $this->get('/about')->assertSee('Calm place to work');

        Livewire::test(ManageOrderRatings::class)->callTableAction('hide', $rating);
        $this->get('/about')->assertDontSee('Calm place to work');
    }

    public function test_an_old_rating_approved_today_shows_first_even_when_the_page_is_full(): void
    {
        $old = $this->rating(5, 'The old one approved last');
        $this->travel(1)->days();
        foreach (range(1, PageController::RATINGS_ON_ABOUT) as $n) {
            $this->rating(5, "Newer rating {$n}")->moveTo(RatingStatus::Approved, null);
        }
        $this->get('/about')->assertDontSee('The old one approved last');

        $this->travel(1)->hours();
        $old->moveTo(RatingStatus::Approved, null);

        $this->get('/about')->assertOk()
            ->assertSeeInOrder(['The old one approved last', 'Newer rating '.PageController::RATINGS_ON_ABOUT])
            ->assertDontSee('Newer rating 1<', false);
        $this->assertSame($old->id, OrderRating::forSite()->first()->id);
    }

    public function test_ratings_list_the_waiting_ones_first_then_the_others_newest_first(): void
    {
        $approvedOld = $this->rating();
        $pendingOld = $this->rating();
        $hidden = $this->rating();
        $pendingNew = $this->rating();
        $approvedNew = $this->rating();
        $approvedOld->moveTo(RatingStatus::Approved, null);
        $hidden->moveTo(RatingStatus::Hidden, null);
        $approvedNew->moveTo(RatingStatus::Approved, null);
        $expected = [$pendingNew->id, $pendingOld->id, $approvedNew->id, $hidden->id, $approvedOld->id];

        $this->assertSame($expected, OrderRating::inboxOrder()->pluck('id')->all());

        Filament::setCurrentPanel('admin');
        $this->actingAs($owner = User::factory()->owner()->create());
        Livewire::test(ManageOrderRatings::class)->assertCanSeeTableRecords(OrderRating::inboxOrder()->get(), inOrder: true);

        Sanctum::actingAs($owner);
        $this->assertSame($expected, $this->getJson('/api/v1/ratings')->assertOk()->json('data.*.id'));
    }

    public function test_messages_list_unread_first_then_the_rest_and_the_replied_last(): void
    {
        $repliedOld = ContactMessage::factory()->create(['read_at' => now(), 'replied_at' => now(), 'replied_via' => 'email']);
        $readOld = ContactMessage::factory()->create(['read_at' => now()]);
        $unreadOld = ContactMessage::factory()->create();
        $readNew = ContactMessage::factory()->create(['read_at' => now()]);
        $unreadNew = ContactMessage::factory()->create();
        $repliedNew = ContactMessage::factory()->create(['read_at' => now(), 'replied_at' => now(), 'replied_via' => 'whatsapp']);
        $expected = [$unreadNew->id, $unreadOld->id, $readNew->id, $readOld->id, $repliedNew->id, $repliedOld->id];

        $this->assertSame($expected, ContactMessage::inboxOrder()->pluck('id')->all());

        Filament::setCurrentPanel('admin');
        $this->actingAs($owner = User::factory()->owner()->create());
        Livewire::test(ManageContactMessages::class)->assertCanSeeTableRecords(ContactMessage::inboxOrder()->get(), inOrder: true);

        Sanctum::actingAs($owner);
        $list = $this->getJson('/api/v1/contact-messages')->assertOk()->assertJsonPath('unread', 2)->assertJsonPath('replied', 2);
        $this->assertSame($expected, $list->json('data.*.id'));
        $this->assertSame([$repliedNew->id, $repliedOld->id], $this->getJson('/api/v1/contact-messages?replied=1')->json('data.*.id'));
    }

    public function test_a_message_carries_its_reply_links_and_is_marked_replied_only_when_the_owner_says_so(): void
    {
        $message = ContactMessage::factory()->create(['first_name' => 'سارة', 'phone' => '0791234567', 'email' => 'sara@example.com', 'locale' => 'ar']);
        $noPhone = ContactMessage::factory()->create(['phone' => null, 'email' => 'guest@example.com']);
        Sanctum::actingAs(User::factory()->owner()->create());

        $rows = collect($this->getJson('/api/v1/contact-messages')->assertOk()->json('data'))->keyBy('id');
        $row = $rows[$message->id];
        $this->assertSame('https://wa.me/962791234567?text='.rawurlencode('مرحباً سارة، معك ذا لاين كوفي هاوس.'), $row['whatsapp_url']);
        $this->assertSame('mailto:sara@example.com?subject='.rawurlencode('رد من ذا لاين | Reply from The Line'), $row['mailto_url']);
        $this->assertFalse($row['replied']);
        $this->assertNull($rows[$noPhone->id]['whatsapp_url']);
        $this->assertNotNull($rows[$noPhone->id]['mailto_url']);

        // Opening the links changes nothing on the server: the message is still not replied
        $this->assertNull($message->refresh()->replied_at);

        $this->postJson("/api/v1/contact-messages/{$message->id}/replied", ['via' => 'sms'])->assertUnprocessable();
        $this->postJson("/api/v1/contact-messages/{$message->id}/replied", ['via' => 'whatsapp'])->assertOk()
            ->assertJsonPath('data.replied', true)->assertJsonPath('data.replied_via', 'whatsapp')->assertJsonPath('data.read', true);
        $this->assertNotNull($message->refresh()->replied_at);
        $this->assertNotNull($message->read_at);
    }

    public function test_staff_cannot_mark_a_message_replied(): void
    {
        $message = ContactMessage::factory()->create();
        Sanctum::actingAs(User::factory()->staff()->create());

        $this->postJson("/api/v1/contact-messages/{$message->id}/replied", ['via' => 'email'])->assertForbidden();
        $this->assertNull($message->refresh()->replied_at);
    }

    public function test_the_web_admin_opens_a_message_as_read_and_marks_it_replied(): void
    {
        Filament::setCurrentPanel('admin');
        $message = ContactMessage::factory()->create(['phone' => '0791234567']);
        $this->actingAs(User::factory()->owner()->create());

        Livewire::test(ManageContactMessages::class)
            ->assertTableActionHasUrl('replyWhatsapp', $message->whatsappUrl(), $message)
            ->assertTableActionHasUrl('replyEmail', $message->mailtoUrl(), $message)
            ->mountTableAction('view', $message);
        $this->assertNotNull($message->refresh()->read_at);
        $this->assertNull($message->replied_at);

        Livewire::test(ManageContactMessages::class)->callTableAction('markReplied', $message, ['via' => 'email'])->assertHasNoTableActionErrors();
        $this->assertSame('email', $message->refresh()->replied_via);
        $this->assertNotNull($message->replied_at);
    }

    public function test_the_side_menu_counts_come_in_one_call_and_follow_the_role(): void
    {
        Order::factory()->count(2)->create(); // pending
        Order::factory()->status(OrderStatus::Completed)->create();
        WaiterCall::factory()->create(['sales_unit_id' => SalesUnit::factory()->create()->id]);
        ContactMessage::factory()->count(3)->create();
        ContactMessage::factory()->create(['read_at' => now()]);
        $this->rating();
        $this->rating()->moveTo(RatingStatus::Approved, null);

        Sanctum::actingAs(User::factory()->owner()->create());
        $this->getJson('/api/v1/counts')->assertOk()->assertExactJson(['data' => ['live' => 2, 'calls' => 1, 'messages' => 3, 'ratings' => 1]]);

        Sanctum::actingAs(User::factory()->staff()->create());
        $this->getJson('/api/v1/counts')->assertOk()->assertExactJson(['data' => ['live' => 2, 'calls' => 1]]);
    }

    public function test_the_web_admin_shows_ratings_then_messages_with_their_badges(): void
    {
        $this->assertNull(OrderRatingResource::getNavigationBadge());
        $this->assertNull(ContactMessageResource::getNavigationBadge());

        $this->rating();
        ContactMessage::factory()->count(2)->create();

        $this->assertSame('1', OrderRatingResource::getNavigationBadge());
        $this->assertSame('2', ContactMessageResource::getNavigationBadge());
        $this->assertSame(OrderRatingResource::getNavigationSort() + 1, ContactMessageResource::getNavigationSort());
        $this->assertSame(OrderRatingResource::getNavigationGroup(), ContactMessageResource::getNavigationGroup());
    }
}
