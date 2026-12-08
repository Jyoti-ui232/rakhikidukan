<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Mail\PaymentReceivedMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\PaymentService;
use App\Services\Payments\RazorpayGateway;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\CommerceSeeder;
use Database\Seeders\InternationalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class StorefrontPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $this->seed(CommerceSeeder::class);
    }

    public function test_cod_india_order_sends_placed_mail_and_records_pending_cod_payment(): void
    {
        Mail::fake();

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $unit = (float) $product->countryPrices()->firstOrFail()->effectiveAmount();

        $this->post(route('cart.store', $product), ['qty' => 1])->assertRedirect(route('cart'));

        $this->post(route('checkout.store'), $this->checkoutPayload([
            'payment_method' => 'cod',
            'expected_grand_total' => number_format($unit, 2, '.', ''),
        ]))->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('pending', $order->payment_status);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'gateway' => 'cod',
            'status' => 'pending',
        ]);

        Mail::assertQueued(OrderPlacedMail::class, function (OrderPlacedMail $mail) use ($order): bool {
            return $mail->order->is($order);
        });
    }

    public function test_online_checkout_redirects_to_pay_page_and_never_marks_paid_without_keys(): void
    {
        Mail::fake();
        config([
            'payments.razorpay.key_id' => null,
            'payments.razorpay.key_secret' => null,
        ]);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $unit = (float) $product->countryPrices()->firstOrFail()->effectiveAmount();

        $this->withSession([
            'storefront.country_iso2' => 'US',
            'storefront.currency_code' => 'USD',
        ])->post(route('cart.store', $product), ['qty' => 1]);

        // US may use INR catalogue price fallback; use summarized total via a second get after cart.
        $this->withSession([
            'storefront.country_iso2' => 'IN',
            'storefront.currency_code' => 'INR',
        ]);

        $this->post(route('checkout.store'), $this->checkoutPayload([
            'payment_method' => 'razorpay',
            'expected_grand_total' => number_format($unit, 2, '.', ''),
            'shipping_country_iso2' => 'IN',
        ]))->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('razorpay', $order->payment_method);
        $this->assertSame('awaiting_payment', $order->payment_status);
        $this->assertNull($order->paid_at);

        $this->withSession(['storefront.last_order_number' => $order->order_number])
            ->get(route('checkout.pay', $order))
            ->assertOk()
            ->assertSee('Online payment is not configured')
            ->assertSee('awaiting payment');

        $this->assertDatabaseMissing('payments', [
            'order_id' => $order->id,
            'status' => 'paid',
        ]);
    }

    public function test_verified_checkout_signature_marks_order_paid_once(): void
    {
        Mail::fake();

        $order = $this->makeAwaitingOrder();

        $gateway = Mockery::mock(RazorpayGateway::class);
        $gateway->shouldReceive('verifyPaymentSignature')->once()->andReturn(true);
        $this->app->instance(RazorpayGateway::class, $gateway);

        $payload = [
            'razorpay_order_id' => 'order_test_123',
            'razorpay_payment_id' => 'pay_test_123',
            'razorpay_signature' => 'sig_test_123',
        ];

        $order->forceFill(['razorpay_order_id' => 'order_test_123'])->save();

        $this->withSession(['storefront.last_order_number' => $order->order_number])
            ->post(route('checkout.pay.verify', $order), $payload)
            ->assertRedirect(route('checkout.confirmation', $order));

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'gateway_payment_id' => 'pay_test_123',
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('transactions', [
            'gateway_ref' => 'pay_test_123',
            'type' => 'charge',
            'status' => 'success',
        ]);

        Mail::assertQueued(PaymentReceivedMail::class);

        // Duplicate verify should not create a second paid payment row.
        $this->withSession(['storefront.last_order_number' => $order->order_number])
            ->post(route('checkout.pay.verify', $order), $payload)
            ->assertRedirect(route('checkout.confirmation', $order));

        $this->assertSame(1, Payment::query()->where('order_id', $order->id)->where('status', 'paid')->count());
    }

    public function test_invalid_checkout_signature_does_not_mark_paid(): void
    {
        $order = $this->makeAwaitingOrder();
        $order->forceFill(['razorpay_order_id' => 'order_test_bad'])->save();

        $gateway = Mockery::mock(RazorpayGateway::class);
        $gateway->shouldReceive('verifyPaymentSignature')->once()->andReturn(false);
        $this->app->instance(RazorpayGateway::class, $gateway);

        $this->withSession(['storefront.last_order_number' => $order->order_number])
            ->from(route('checkout.pay', $order))
            ->post(route('checkout.pay.verify', $order), [
                'razorpay_order_id' => 'order_test_bad',
                'razorpay_payment_id' => 'pay_bad',
                'razorpay_signature' => 'bad_sig',
            ])
            ->assertSessionHasErrors('payment');

        $order->refresh();
        $this->assertSame('awaiting_payment', $order->payment_status);
        $this->assertNull($order->paid_at);
    }

    public function test_webhook_requires_valid_signature_and_deduplicates(): void
    {
        config(['payments.razorpay.webhook_secret' => 'whsec_test']);

        $order = $this->makeAwaitingOrder();
        $order->forceFill(['razorpay_order_id' => 'order_wh_1'])->save();

        $payload = json_encode([
            'id' => 'evt_duplicate_1',
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_wh_1',
                        'order_id' => 'order_wh_1',
                        'status' => 'captured',
                        'amount' => (int) round(((float) $order->grand_total) * 100),
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $gateway = Mockery::mock(RazorpayGateway::class);
        $gateway->shouldReceive('hasWebhookSecret')->andReturn(true);
        $gateway->shouldReceive('verifyWebhookSignature')->andReturn(true);
        $this->app->instance(RazorpayGateway::class, $gateway);

        Mail::fake();

        $this->call(
            'POST',
            route('webhooks.razorpay'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X-Razorpay-Signature' => 'valid',
            ],
            $payload
        )->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(1, PaymentWebhookEvent::query()->where('event_id', 'evt_duplicate_1')->count());

        $this->call(
            'POST',
            route('webhooks.razorpay'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X-Razorpay-Signature' => 'valid',
            ],
            $payload
        )->assertOk()
            ->assertHeader('X-Webhook-Status', 'duplicate');

        $this->assertSame(1, Payment::query()->where('gateway_payment_id', 'pay_wh_1')->count());
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        config(['payments.razorpay.webhook_secret' => 'whsec_test']);

        $gateway = Mockery::mock(RazorpayGateway::class);
        $gateway->shouldReceive('hasWebhookSecret')->andReturn(true);
        $gateway->shouldReceive('verifyWebhookSignature')->once()->andReturn(false);
        $this->app->instance(RazorpayGateway::class, $gateway);

        $this->call(
            'POST',
            route('webhooks.razorpay'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X-Razorpay-Signature' => 'invalid',
            ],
            '{"event":"payment.captured"}'
        )->assertStatus(400);

        $this->assertDatabaseCount('payment_webhook_events', 0);
    }

    public function test_payment_service_create_order_uses_gateway_when_configured(): void
    {
        $order = $this->makeAwaitingOrder();

        $gateway = Mockery::mock(RazorpayGateway::class);
        $gateway->shouldReceive('isConfigured')->andReturn(true);
        $gateway->shouldReceive('createOrder')->once()->andReturn([
            'id' => 'order_created_1',
            'amount' => (int) round(((float) $order->grand_total) * 100),
            'currency' => 'INR',
            'receipt' => $order->order_number,
        ]);
        $this->app->instance(RazorpayGateway::class, $gateway);

        $payment = app(PaymentService::class)->ensureRazorpayOrder($order->fresh());

        $this->assertSame('created', $payment->status);
        $this->assertSame('order_created_1', $payment->gateway_order_id);
        $this->assertSame('order_created_1', $order->fresh()->razorpay_order_id);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'email' => 'guest@example.com',
            'shipping_first_name' => 'Asha',
            'shipping_last_name' => 'Sharma',
            'shipping_phone' => '9999999999',
            'shipping_line1' => '12 Festival Road',
            'shipping_city' => 'Jaipur',
            'shipping_state' => 'Rajasthan',
            'shipping_postal_code' => '302001',
            'shipping_country_iso2' => 'IN',
            'billing_same_as_shipping' => 1,
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
            'expected_grand_total' => '0.00',
            'idempotency_key' => 'pay-test-'.uniqid(),
            'accept_terms' => 1,
        ], $overrides);
    }

    private function makeAwaitingOrder(): Order
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $unit = (float) $product->countryPrices()->firstOrFail()->effectiveAmount();

        $this->actingAs($user)
            ->post(route('cart.store', $product), ['qty' => 1]);

        $this->actingAs($user)
            ->post(route('checkout.store'), $this->checkoutPayload([
                'email' => $user->email,
                'payment_method' => 'razorpay',
                'expected_grand_total' => number_format($unit, 2, '.', ''),
            ]));

        return Order::query()->where('user_id', $user->id)->firstOrFail();
    }
}
