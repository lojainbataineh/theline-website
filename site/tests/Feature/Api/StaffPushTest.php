<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Models\ContactMessage;
use App\Models\DeviceToken;
use App\Models\Order;
use App\Models\OrderRating;
use App\Models\SalesUnit;
use App\Models\User;
use App\Models\WaiterCall;
use App\Shop\Push\StaffPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StaffPushTest extends TestCase
{
    use RefreshDatabase;

    private string $credentials;

    /**
     * @var (\Closure(Request): mixed)|null
     */
    private ?\Closure $fcmAnswer = null;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);

        $this->credentials = tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($this->credentials, json_encode([
            'project_id' => 'theline-test',
            'client_email' => 'push@theline-test.iam.gserviceaccount.com',
            'private_key' => $pem,
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
        config(['services.fcm.credentials' => $this->credentials]);

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'test-access', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => fn (Request $request) => $this->fcmAnswer
                ? ($this->fcmAnswer)($request)
                : Http::response(['name' => 'projects/theline-test/messages/1']),
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->credentials);

        parent::tearDown();
    }

    public function test_a_new_order_reaches_every_team_device_as_data_for_the_alarm_channel(): void
    {
        DeviceToken::factory()->for(User::factory()->staff()->create())->create(['token' => 'staff-phone']);
        DeviceToken::factory()->for(User::factory()->owner()->create(['locale' => 'en']))->create(['token' => 'owner-phone']);
        DeviceToken::factory()->for(User::factory()->create())->create(['token' => 'not-team']);
        $order = Order::factory()->atTable(SalesUnit::factory()->create(['number' => 7]))->create(['number' => 1009, 'total' => 6]);

        $this->assertSame(2, app(StaffPush::class)->sendNewOrder($order->id));

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'oauth2')
            && $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
            && substr_count($request['assertion'], '.') === 2);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://fcm.googleapis.com/v1/projects/theline-test/messages:send'
            && $request->hasHeader('Authorization', 'Bearer test-access')
            && $request['message']['token'] === 'staff-phone'
            && $request['message']['data']['title'] === "طلب جديد \u{2066}#1009\u{2069}"
            && str_contains($request['message']['data']['body'], 'طاولة 7 (#7)')
            && $request['message']['data']['type'] === 'new_order'
            && $request['message']['data']['order'] === $order->reference
            && $request['message']['data']['number'] === '1009'
            && $request['message']['data']['channel'] === 'theline_orders'
            && ! isset($request['message']['notification'])
            && ! isset($request['message']['android']['notification'])
            && $request['message']['android']['priority'] === 'HIGH');

        Http::assertSent(fn (Request $request): bool => ($request['message']['token'] ?? null) === 'owner-phone'
            && $request['message']['data']['title'] === 'New order #1009');

        Http::assertNotSent(fn (Request $request): bool => ($request['message']['token'] ?? null) === 'not-team');
    }

    public function test_a_withdrawn_order_is_a_quiet_notice_for_the_team(): void
    {
        DeviceToken::factory()->for(User::factory()->staff()->create())->create(['token' => 'staff-phone']);
        $order = Order::factory()->create(['number' => 1012]);

        $this->assertSame(1, app(StaffPush::class)->sendWithdrawn($order->id));

        Http::assertSent(fn (Request $request): bool => ($request['message']['data']['type'] ?? null) === 'order_withdrawn'
            && $request['message']['data']['order'] === $order->reference
            && $request['message']['data']['channel'] === 'theline_quiet'
            && str_contains($request['message']['data']['title'], '1012')
            && ! isset($request['message']['notification']));
    }

    public function test_a_waiter_call_is_pushed(): void
    {
        DeviceToken::factory()->for(User::factory()->staff()->create())->create(['token' => 'staff-phone']);
        $call = WaiterCall::factory()->create(['sales_unit_id' => SalesUnit::factory()->create(['number' => 3])->id, 'note' => 'Water']);

        $this->assertSame(1, app(StaffPush::class)->sendWaiterCall($call->id));

        Http::assertSent(fn (Request $request): bool => ($request['message']['data']['type'] ?? null) === 'waiter_call'
            && $request['message']['data']['title'] === 'نداء النادل'
            && $request['message']['data']['body'] === 'طاولة 3 (#3) — Water'
            && $request['message']['data']['channel'] === 'theline_waiter'
            && ! isset($request['message']['notification']));
    }

    public function test_a_dead_token_is_removed_and_other_errors_keep_it(): void
    {
        $dead = DeviceToken::factory()->for(User::factory()->staff()->create())->create(['token' => 'gone']);
        $busy = DeviceToken::factory()->for(User::factory()->staff()->create())->create(['token' => 'busy']);
        $this->fcmAnswer = fn (Request $request) => $request['message']['token'] === 'gone'
            ? Http::response(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404)
            : Http::response(['error' => ['status' => 'UNAVAILABLE']], 503);

        $this->assertSame(0, app(StaffPush::class)->sendNewOrder(Order::factory()->create()->id));

        $this->assertModelMissing($dead);
        $this->assertModelExists($busy);
    }

    public function test_without_credentials_nothing_is_sent(): void
    {
        config(['services.fcm.credentials' => null]);
        DeviceToken::factory()->for(User::factory()->staff()->create())->create();

        $this->assertSame(0, app(StaffPush::class)->sendNewOrder(Order::factory()->create()->id));
        Http::assertNothingSent();
    }

    public function test_the_access_token_is_reused(): void
    {
        DeviceToken::factory()->for(User::factory()->staff()->create())->create();
        $push = app(StaffPush::class);

        $push->sendNewOrder(Order::factory()->create()->id);
        $push->sendNewOrder(Order::factory()->create()->id);

        Http::assertSentCount(3);
    }

    public function test_a_waiter_call_from_the_table_sends_the_push_after_the_response(): void
    {
        DeviceToken::factory()->for(User::factory()->staff()->create())->create(['token' => 'staff-phone']);
        SalesUnit::factory()->create(['number' => 4]);

        $this->get('/menu?table=TABLE%204&source=qr');
        $this->postJson('/waiter-calls', ['note' => 'Bill'])->assertCreated();

        Http::assertSent(fn (Request $request): bool => ($request['message']['data']['type'] ?? null) === 'waiter_call');
    }

    public function test_a_new_message_and_a_new_rating_reach_the_owners_only_on_the_inbox_channel(): void
    {
        DeviceToken::factory()->for(User::factory()->staff()->create())->create(['token' => 'staff-phone']);
        DeviceToken::factory()->for(User::factory()->owner()->create())->create(['token' => 'owner-phone']);
        DeviceToken::factory()->for(User::factory()->owner()->create(['locale' => 'en']))->create(['token' => 'owner-phone-en']);
        $message = ContactMessage::factory()->create(['first_name' => 'Sara', 'message' => "Do you open\non Fridays?"]);
        $order = Order::factory()->status(OrderStatus::Completed)->create(['number' => 1010]);
        $rating = OrderRating::create(['order_id' => $order->id, 'customer_id' => $order->customer_id, 'stars' => 4, 'comment' => 'Nice']);

        $this->assertSame(2, app(StaffPush::class)->sendNewMessage($message->id));
        $this->assertSame(2, app(StaffPush::class)->sendNewRating($rating->id));

        Http::assertNotSent(fn (Request $request): bool => ($request['message']['token'] ?? null) === 'staff-phone');
        Http::assertSent(fn (Request $request): bool => ($request['message']['token'] ?? null) === 'owner-phone'
            && $request['message']['data']['type'] === 'new_message'
            && $request['message']['data']['channel'] === 'theline_inbox'
            && $request['message']['data']['message'] === (string) $message->id
            && $request['message']['data']['title'] === 'رسالة جديدة من Sara'
            && $request['message']['data']['body'] === 'Do you open on Fridays?'
            && ! isset($request['message']['notification']));
        Http::assertSent(fn (Request $request): bool => ($request['message']['token'] ?? null) === 'owner-phone-en'
            && $request['message']['data']['type'] === 'new_rating'
            && $request['message']['data']['channel'] === 'theline_inbox'
            && $request['message']['data']['rating'] === (string) $rating->id
            && $request['message']['data']['title'] === 'New rating ★★★★'
            && str_contains($request['message']['data']['body'], '#1010')
            && str_contains($request['message']['data']['body'], 'Nice')
            && ! isset($request['message']['notification']));
    }
}
