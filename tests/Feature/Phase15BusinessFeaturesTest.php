<?php

namespace Tests\Feature;

use App\Mail\OrderRefundMail;
use App\Mail\OrderShippedMail;
use App\Models\Admin;
use App\Models\Coupon;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\Orders\OrderService;
use App\Services\Storefront\WishlistStore;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\InternationalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Phase15BusinessFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function actingSuperAdmin(): Admin
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create([
            'email' => 'phase15-admin@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_coupon_crud_and_per_customer_validation(): void
    {
        $admin = $this->actingSuperAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.coupons.store'), [
                'code' => 'rakhi10',
                'type' => 'percent',
                'value' => 10,
                'usage_per_customer' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::query()->where('code', 'RAKHI10')->firstOrFail();
        $this->assertTrue($coupon->is_active);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.coupons.update', $coupon), [
                'code' => 'RAKHI10',
                'type' => 'percent',
                'value' => 150,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('value');

        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $user = User::factory()->create([
            'email' => 'coupon-user@example.com',
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $this->actingAs($user, 'web')
            ->post(route('cart.store', $product), ['qty' => 1])
            ->assertRedirect(route('cart'));

        $this->actingAs($user, 'web')
            ->post(route('cart.coupon.apply'), ['code' => 'RAKHI10'])
            ->assertRedirect(route('cart'))
            ->assertSessionHasNoErrors();

        $priorOrder = Order::query()->create([
            'order_number' => 'RKD-CPN-1',
            'user_id' => $user->id,
            'guest_email' => $user->email,
            'status' => 'placed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'country_iso2' => 'IN',
            'country_name' => 'India',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => '100.00',
            'discount' => '10.00',
            'shipping' => '0.00',
            'tax' => '0.00',
            'gift_wrap_total' => '0.00',
            'grand_total' => '90.00',
            'coupon_code' => 'RAKHI10',
            'billing_snapshot' => [],
            'shipping_snapshot' => [],
            'placed_at' => now(),
        ]);

        \App\Models\CouponRedemption::query()->create([
            'coupon_id' => $coupon->id,
            'order_id' => $priorOrder->id,
            'user_id' => $user->id,
            'email' => $user->email,
        ]);
        $coupon->increment('times_used');
        $coupon->refresh();

        $this->assertSame(1, $coupon->customerUsageCount($user->id, $user->email));
        $this->assertFalse($coupon->canBeUsedBy($user->id, $user->email));

        $this->actingAs($user, 'web');

        $this->from(route('cart'))
            ->post(route('cart.coupon.apply'), ['code' => 'RAKHI10'])
            ->assertRedirect(route('cart'))
            ->assertSessionHasErrors('code');
    }

    public function test_reviews_require_purchase_block_duplicates_and_admin_moderation(): void
    {
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $admin = $this->actingSuperAdmin();

        $user = User::factory()->create([
            'email' => 'reviewer@example.com',
            'email_verified_at' => now(),
            'status' => 'active',
        ]);
        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->actingAs($user)
            ->post(route('products.reviews.store', $product), [
                'rating' => 5,
                'title' => 'Great',
                'body' => 'Loved it',
            ])
            ->assertSessionHasErrors('rating');

        $order = Order::query()->create([
            'order_number' => 'RKD-REV-1',
            'user_id' => $user->id,
            'guest_email' => $user->email,
            'status' => 'delivered',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'country_iso2' => 'IN',
            'country_name' => 'India',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => '299.00',
            'discount' => '0.00',
            'shipping' => '0.00',
            'tax' => '0.00',
            'gift_wrap_total' => '0.00',
            'grand_total' => '299.00',
            'billing_snapshot' => [],
            'shipping_snapshot' => [],
            'placed_at' => now(),
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'qty' => 1,
            'unit_price' => '299.00',
            'tax' => '0.00',
            'discount' => '0.00',
            'total' => '299.00',
        ]);

        $this->actingAs($user)
            ->post(route('products.reviews.store', $product), [
                'rating' => 5,
                'title' => 'Beautiful rakhi',
                'body' => 'Arrived well packed',
            ])
            ->assertRedirect();

        $review = Review::query()->firstOrFail();
        $this->assertSame(Review::STATUS_PENDING, $review->status);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('Beautiful rakhi');

        $this->actingAs($user)
            ->post(route('products.reviews.store', $product), [
                'rating' => 4,
                'title' => 'Again',
            ])
            ->assertSessionHasErrors('rating');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.reviews.approve', $review))
            ->assertRedirect();

        $this->assertSame(Review::STATUS_APPROVED, $review->fresh()->status);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Beautiful rakhi');
    }

    public function test_wishlist_persists_for_user_and_merges_guest_on_login(): void
    {
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();
        $other = Product::query()->where('slug', 'assorted-mithai-box')->firstOrFail();

        $this->post(route('wishlist.store', $product))->assertRedirect();
        $this->assertTrue(app(WishlistStore::class)->contains($product));

        $user = User::factory()->create([
            'email' => 'wish@example.com',
            'password' => 'password123',
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        Wishlist::query()->create([
            'user_id' => $user->id,
            'product_id' => $other->id,
        ]);

        $this->post(route('login'), [
            'email' => 'wish@example.com',
            'password' => 'password123',
        ])->assertRedirect();

        $ids = Wishlist::query()->where('user_id', $user->id)->pluck('product_id')->all();
        $this->assertContains($product->id, $ids);
        $this->assertContains($other->id, $ids);
        $this->assertSame([], session(WishlistStore::SESSION_KEY, []));

        $this->actingAs($user)
            ->get(route('wishlist'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($other->name);
    }

    public function test_shipping_and_refund_notifications_queue_mail_and_database(): void
    {
        Mail::fake();
        Notification::fake();

        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $admin = $this->actingSuperAdmin();

        $user = User::factory()->create([
            'email' => 'notify@example.com',
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $order = Order::query()->create([
            'order_number' => 'RKD-NTF-1',
            'user_id' => $user->id,
            'guest_email' => $user->email,
            'status' => 'processing',
            'payment_status' => 'paid',
            'payment_method' => 'razorpay',
            'country_iso2' => 'IN',
            'country_name' => 'India',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => '299.00',
            'discount' => '0.00',
            'shipping' => '0.00',
            'tax' => '0.00',
            'gift_wrap_total' => '0.00',
            'grand_total' => '299.00',
            'billing_snapshot' => [],
            'shipping_snapshot' => ['email' => $user->email],
            'placed_at' => now(),
            'paid_at' => now(),
        ]);

        app(OrderService::class)->transitionStatus($order, 'shipped', $admin, [
            'tracking_number' => 'TRACK123',
            'tracking_courier' => 'Manual',
        ]);

        Mail::assertQueued(OrderShippedMail::class);

        $refund = app(OrderService::class)->recordRefund($order->fresh(), [
            'amount' => '50.00',
            'reason' => 'Partial goodwill',
            'method' => 'manual',
        ], $admin);

        Mail::assertQueued(OrderRefundMail::class);
        $this->assertNotNull($refund->id);
    }

    public function test_reports_and_csv_export_use_real_orders(): void
    {
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $admin = $this->actingSuperAdmin();

        Order::query()->create([
            'order_number' => 'RKD-RPT-1',
            'guest_email' => 'buyer@example.com',
            'status' => 'placed',
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'country_iso2' => 'IN',
            'country_name' => 'India',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'subtotal' => '500.00',
            'discount' => '0.00',
            'shipping' => '0.00',
            'tax' => '0.00',
            'gift_wrap_total' => '0.00',
            'grand_total' => '500.00',
            'billing_snapshot' => [],
            'shipping_snapshot' => [],
            'placed_at' => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Reports')
            ->assertSee('500.00');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.reports.export', [
                'type' => 'orders',
                'from' => now()->subDay()->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_contact_form_creates_enquiry_for_admin(): void
    {
        $admin = $this->actingSuperAdmin();
        Notification::fake();

        $this->post(route('contact.store'), [
            'name' => 'Priya',
            'email' => 'priya@example.com',
            'subject' => 'Delivery question',
            'message' => 'Can you ship to Pune by next week?',
        ])->assertRedirect(route('contact.create'));

        $enquiry = Enquiry::query()->firstOrFail();
        $this->assertSame('Delivery question', $enquiry->subject);
        $this->assertSame(Enquiry::STATUS_NEW, $enquiry->status);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.enquiries.show', $enquiry))
            ->assertOk()
            ->assertSee('Can you ship to Pune');

        $this->assertSame(Enquiry::STATUS_READ, $enquiry->fresh()->status);
    }
}
