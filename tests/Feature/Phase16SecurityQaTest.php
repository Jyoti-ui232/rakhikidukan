<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CmsPage;
use App\Models\Product;
use App\Models\User;
use App\Services\Admin\MediaUploader;
use App\Services\Catalogue\HomepageCatalogue;
use App\Services\Cms\HtmlSanitizer;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\InternationalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class Phase16SecurityQaTest extends TestCase
{
    use RefreshDatabase;

    private function actingSuperAdmin(): Admin
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create([
            'email' => 'phase16-admin@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_auth_rbac_and_csrf_webhook_exception(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('account.dashboard'))->assertRedirect(route('login'));

        $admin = $this->actingSuperAdmin();

        $content = Admin::factory()->create([
            'email' => 'content-phase16@example.com',
            'password' => 'password123',
        ]);
        $content->assignRole('Content Manager');

        $this->actingAs($content, 'admin')
            ->get(route('admin.reports.index'))
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.reports.index'))
            ->assertOk();

        // Web middleware CSRF is enabled for storefront posts; webhook is the documented exception.
        $bootstrap = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertStringContainsString("'webhooks/razorpay'", $bootstrap);
    }

    public function test_xss_sanitizer_and_upload_mime_guards(): void
    {
        $clean = app(HtmlSanitizer::class)->sanitize(
            '<p>Hi<script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">x</a></p>'
        );
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('onerror', $clean);

        $uploader = app(MediaUploader::class);
        $ok = UploadedFile::fake()->image('ok.jpg', 100, 100);
        $path = $uploader->store($ok, 'phase16');
        $this->assertStringStartsWith('images/uploads/phase16/', $path);

        $this->expectException(\InvalidArgumentException::class);
        $bad = UploadedFile::fake()->create('notes.txt', 10, 'text/plain');
        $uploader->store($bad, 'phase16');
    }

    public function test_webhook_rejects_bad_signature_and_secrets_are_env_backed(): void
    {
        config([
            'payments.razorpay.webhook_secret' => 'whsec_test',
            'payments.razorpay.key_secret' => 'rzp_test_secret',
        ]);

        $this->postJson(route('webhooks.razorpay'), ['event' => 'payment.captured'])
            ->assertStatus(400);

        $paymentsConfig = file_get_contents(config_path('payments.php'));
        $this->assertStringContainsString("env('RAZORPAY_KEY_SECRET')", $paymentsConfig);
        $this->assertStringNotContainsString('rzp_live_', $paymentsConfig);

        $example = file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString('RAZORPAY_KEY_SECRET=', $example);
        $this->assertStringNotContainsString('rzp_live_', $example);
    }

    public function test_session_login_regenerates_and_throttles_are_wired(): void
    {
        $this->seed(InternationalSeeder::class);

        $user = User::factory()->create([
            'email' => 'phase16-user@example.com',
            'password' => 'password123',
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $this->get(route('login'))->assertOk();
        $before = session()->getId();

        $this->post(route('login'), [
            'email' => 'phase16-user@example.com',
            'password' => 'password123',
        ])->assertRedirect();

        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticatedAs($user, 'web');

        $postLogin = collect(app('router')->getRoutes())->first(
            fn ($route) => $route->uri() === 'login' && in_array('POST', $route->methods(), true)
        );
        $this->assertNotNull($postLogin);
        $this->assertTrue(collect($postLogin->gatherMiddleware())->contains(
            fn ($middleware) => is_string($middleware) && str_contains($middleware, 'throttle')
        ));
    }

    public function test_seo_sitemap_robots_and_cms_meta(): void
    {
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        CmsPage::query()->create([
            'title' => 'Shipping help',
            'slug' => 'shipping-help',
            'body' => '<p>Rates appear at checkout.</p>',
            'meta_title' => 'Shipping help | Rakhi Ki Dukan',
            'meta_description' => 'How shipping works',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee('catalogue', false)
            ->assertSee('shipping-help', false);

        $this->get(route('robots'))
            ->assertOk()
            ->assertSee('Sitemap:');

        $this->get(route('pages.show', 'shipping-help'))
            ->assertOk()
            ->assertSee('Shipping help | Rakhi Ki Dukan', false);
    }

    public function test_homepage_cache_pagination_and_lazy_images(): void
    {
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        Cache::flush();
        HomepageCatalogue::clearCache();

        $this->get(route('home'))->assertOk();
        $this->assertTrue(Cache::has('storefront.homepage.IN'));

        $this->get(route('catalogue.index'))->assertOk();

        $html = $this->get(route('catalogue.index'))->getContent();
        $this->assertStringContainsString('loading="lazy"', $html);
    }

    public function test_core_workflow_qa_smoke(): void
    {
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);
        $admin = $this->actingSuperAdmin();

        $product = Product::query()->where('slug', 'pearl-thread-designer-rakhi')->firstOrFail();

        $this->get(route('home'))->assertOk()->assertSee('Rakhi Ki Dukan', false);
        $this->get(route('catalogue.index'))->assertOk();
        $this->get(route('products.show', $product))->assertOk();
        $this->post(route('cart.store', $product), ['qty' => 1])->assertRedirect(route('cart'));
        $this->get(route('cart'))->assertOk()->assertSee($product->name);
        $this->get(route('checkout'))->assertOk();
        $this->get(route('contact.create'))->assertOk();
        $this->get(route('wishlist'))->assertOk();

        $this->actingAs($admin, 'admin');
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.orders.index'))->assertOk();
        $this->get(route('admin.coupons.index'))->assertOk();
        $this->get(route('admin.reviews.index'))->assertOk();
        $this->get(route('admin.enquiries.index'))->assertOk();
        $this->get(route('admin.reports.index'))->assertOk();
        $this->get(route('admin.cms.banners.index'))->assertOk();
    }
}
