<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Livewire\OrderTracker;
use App\Models\Order;
use App\Models\PushSubscription;
use App\Models\SalesUnit;
use App\Models\User;
use App\Shop\Push\CustomerPush;
use App\Shop\Push\WebPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The customer's order notifications (protocol Step 10, item 30): the keys command, a subscription saved only from the
 * page of the customer's own open order and only for a known push service, each push type with the push service faked
 * (encrypted for the browser and signed with the site's keys), and a dead subscription removed.
 */
class CustomerPushTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/abc123';

    /** The browser's own key pair and secret, so the test can read what the site sent. */
    private \OpenSSLAsymmetricKey $browserKey;

    private string $browserPublic;

    private string $authSecret;

    /** @var array<int, int> status codes the fake push service answers in turn */
    private array $answers = [];

    protected function setUp(): void
    {
        parent::setUp();

        $keys = WebPush::newKeys();
        config(['services.webpush.public_key' => $keys['public'], 'services.webpush.private_key' => $keys['private']]);

        $this->browserKey = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $ec = openssl_pkey_get_details($this->browserKey)['ec'];
        $this->browserPublic = "\x04".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT).str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
        $this->authSecret = random_bytes(16);

        Http::fake(['fcm.googleapis.com/*' => fn () => Http::response('', array_shift($this->answers) ?? 201)]);
    }

    /** @return array{endpoint: string, keys: array{p256dh: string, auth: string}} */
    private function browser(string $endpoint = self::ENDPOINT): array
    {
        return ['endpoint' => $endpoint, 'keys' => ['p256dh' => WebPush::b64($this->browserPublic), 'auth' => WebPush::b64($this->authSecret)]];
    }

    private function subscribe(Order $order, string $locale = 'ar'): PushSubscription
    {
        return PushSubscription::create([
            'customer_id' => $order->customer_id,
            'endpoint' => self::ENDPOINT,
            'endpoint_hash' => hash('sha256', self::ENDPOINT),
            'p256dh' => WebPush::b64($this->browserPublic),
            'auth' => WebPush::b64($this->authSecret),
            'locale' => $locale,
        ]);
    }

    /** Reads a sent message the way the browser does (RFC 8291). */
    private function decrypt(string $body): array
    {
        $salt = substr($body, 0, 16);
        $serverPublic = substr($body, 21, 65);
        $sealed = substr($body, 86);
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$serverPublic), 64, "\n")."-----END PUBLIC KEY-----\n";
        $shared = openssl_pkey_derive(openssl_pkey_get_public($pem), $this->browserKey, 32);
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0".$this->browserPublic.$serverPublic, $this->authSecret);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $plain = openssl_decrypt(substr($sealed, 0, -16), 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, substr($sealed, -16));

        $this->assertNotFalse($plain, 'The browser could not read the message.');

        return json_decode(rtrim($plain, "\x02"), true);
    }

    /** @return list<array<string, mixed>> every message sent so far, read by the browser */
    private function sent(): array
    {
        return Http::recorded()->map(fn (array $pair): array => $this->decrypt($pair[0]->body()))->values()->all();
    }

    public function test_the_keys_command_writes_them_into_env_without_printing_them(): void
    {
        $env = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($env, "APP_NAME=TheLine\nVAPID_PUBLIC_KEY=\n");

        $this->artisan('push:keys', ['--env-file' => $env])->assertSuccessful()
            ->doesntExpectOutputToContain('VAPID_PRIVATE_KEY=');
        $written = file_get_contents($env);
        preg_match('/^VAPID_PUBLIC_KEY=(\S+)$/m', $written, $public);
        preg_match('/^VAPID_PRIVATE_KEY=(\S+)$/m', $written, $private);
        $this->assertSame(65, strlen(WebPush::unb64($public[1])));
        $this->assertSame(32, strlen(WebPush::unb64($private[1])));
        $this->assertSame(1, substr_count($written, 'VAPID_PUBLIC_KEY='));

        // Keys already there are kept unless --force
        $this->artisan('push:keys', ['--env-file' => $env])->assertSuccessful();
        $this->assertSame($written, file_get_contents($env));

        @unlink($env);
    }

    public function test_a_subscription_is_saved_only_from_the_customers_own_open_order(): void
    {
        $order = Order::factory()->create();
        $other = Order::factory()->create();
        session(['customer_id' => $order->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $order])->assertSee('id="pushCard"', false)->assertSee(__('customer_push.card_on'));

        $this->postJson(route('orders.push', $other), $this->browser())->assertNotFound();
        $this->postJson(route('orders.push', $order), $this->browser())->assertCreated();
        // The same browser again: still one row
        $this->postJson(route('orders.push', $order), $this->browser())->assertCreated();
        $this->assertSame(1, PushSubscription::count());
        $this->assertSame($order->customer_id, PushSubscription::first()->customer_id);

        $order->update(['status' => OrderStatus::Completed]);
        $this->postJson(route('orders.push', $order), $this->browser('https://fcm.googleapis.com/fcm/send/other'))->assertUnprocessable();

        session()->forget('customer_id');
        $this->postJson(route('orders.push', $other), $this->browser())->assertNotFound();
    }

    public function test_an_unknown_push_address_is_refused(): void
    {
        $order = Order::factory()->create();
        session(['customer_id' => $order->customer_id]);

        foreach (['https://evil.example.com/push/1', 'http://fcm.googleapis.com/fcm/send/1', 'https://fcm.googleapis.com.evil.io/x'] as $endpoint) {
            $this->postJson(route('orders.push', $order), $this->browser($endpoint))->assertUnprocessable();
        }
        $this->postJson(route('orders.push', $order), $this->browser('https://web.push.apple.com/QGx'))->assertCreated();
        $this->assertSame(['https://web.push.apple.com/QGx'], PushSubscription::pluck('endpoint')->all());
    }

    public function test_accepting_sends_the_time_after_the_response_signed_with_the_sites_keys(): void
    {
        $this->travelTo(now()->setTime(17, 0));
        $order = Order::factory()->create(['number' => 1031]);
        $this->subscribe($order);

        $order->moveTo(OrderStatus::Confirmed, User::factory()->staff()->create(), minutes: 15);
        Http::assertNothingSent();
        $this->app->terminate();

        $message = $this->sent()[0];
        $this->assertSame('انقبل طلبك #1031 ✅', $message['title']);
        $this->assertStringContainsString('5:15', $message['body']);
        $this->assertSame(route('orders.show', $order), $message['url']);

        Http::assertSent(function (Request $request): bool {
            preg_match('/^vapid t=([^,]+), k=(\S+)$/', $request->header('Authorization')[0], $vapid);
            [$head, $claims] = array_map(fn ($part) => json_decode(WebPush::unb64($part), true), array_slice(explode('.', $vapid[1]), 0, 2));

            return $vapid[2] === config('services.webpush.public_key')
                && $head['alg'] === 'ES256'
                && $claims['aud'] === 'https://fcm.googleapis.com'
                && str_starts_with($claims['sub'], 'mailto:')
                && $request->header('Content-Encoding')[0] === 'aes128gcm'
                && $request->header('TTL')[0] !== '';
        });
    }

    public function test_ready_is_worded_per_channel(): void
    {
        $push = app(CustomerPush::class);
        $table = Order::factory()->atTable(SalesUnit::factory()->create(['number' => 3]))->create();
        $pickup = Order::factory()->create();

        $this->assertSame(__('customer_push.ready.table', [], 'ar'), $push->text($table, 'ready', 'ar')[1]);
        $this->assertSame(__('customer_push.ready.pickup', [], 'en'), $push->text($pickup, 'ready', 'en')[1]);

        $this->subscribe($table, 'en');
        $this->assertSame(1, $push->send($table->id, 'ready'));
        $this->assertSame('We are bringing it to your table now', $this->sent()[0]['body']);
    }

    public function test_a_cancel_by_the_shop_carries_the_reason_and_the_customers_own_cancel_sends_nothing(): void
    {
        $order = Order::factory()->create();
        $this->subscribe($order);
        $order->moveTo(OrderStatus::Cancelled, User::factory()->staff()->create(), 'Out of milk');
        $this->app->terminate();
        $this->assertSame('السبب: Out of milk', $this->sent()[0]['body']);

        $own = Order::factory()->create(['customer_id' => $order->customer_id]);
        $this->assertTrue($own->cancelByCustomer('Changed my mind'));
        $this->app->terminate();
        // terminate() runs the earlier callback again; nothing is about the customer's own order
        $this->assertSame(['order-'.$order->reference], array_values(array_unique(array_column($this->sent(), 'tag'))));
    }

    public function test_a_changed_time_is_sent(): void
    {
        $this->travelTo(now()->setTime(17, 0));
        $order = Order::factory()->create(['status' => OrderStatus::Confirmed, 'promised_at' => now()->addMinutes(10)]);
        $this->subscribe($order);

        $this->assertTrue($order->shiftTime(5));
        $this->app->terminate();

        $this->assertStringContainsString('5:15', $this->sent()[0]['body']);
    }

    public function test_a_subscription_the_push_service_reports_gone_is_deleted(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Processing]);
        $this->subscribe($order);
        $this->answers = [410];

        $this->assertSame(0, app(CustomerPush::class)->send($order->id, 'ready'));
        $this->assertSame(0, PushSubscription::count());
    }

    public function test_without_keys_nothing_is_sent_and_the_team_is_never_blocked(): void
    {
        config(['services.webpush.public_key' => null]);
        $order = Order::factory()->create();
        $this->subscribe($order);
        $this->answers = [500];

        $order->moveTo(OrderStatus::Confirmed, User::factory()->staff()->create());
        $this->app->terminate();

        Http::assertNothingSent();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }
}
