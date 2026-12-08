<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Banner;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\CmsPage;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\Cms\HtmlSanitizer;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\InternationalSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminCmsTest extends TestCase
{
    use RefreshDatabase;

    private function actingSuperAdmin(): Admin
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Admin::factory()->create([
            'email' => 'cms-admin@example.com',
            'password' => 'password123',
        ]);
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_banner_page_blog_menu_seo_and_sanitizer(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.cms.banners.index'))
            ->assertOk()
            ->assertSee('Homepage banners');

        $desktop = UploadedFile::fake()->image('hero-desktop.jpg', 1600, 900);
        $mobile = UploadedFile::fake()->image('hero-mobile.jpg', 800, 1000);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.cms.banners.store'), [
                'title' => 'Swiper hero banner',
                'subtitle' => 'Premium slide',
                'button_text' => 'Shop now',
                'url' => '/catalogue',
                'is_active' => '1',
                'sort_order' => 3,
                'desktop_image_file' => $desktop,
                'mobile_image_file' => $mobile,
            ])
            ->assertRedirect(route('admin.cms.banners.index'));

        $banner = Banner::query()->where('title', 'Swiper hero banner')->firstOrFail();
        $this->assertSame('Shop now', $banner->button_text);
        $this->assertNotEmpty($banner->desktop_image);
        $this->assertNotEmpty($banner->mobile_image);
        $this->assertTrue(File::exists(public_path($banner->desktop_image)));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('rkd-hero-swiper', false)
            ->assertSee('Swiper hero banner')
            ->assertSee('Shop now')
            ->assertSee('data-rkd-hero-swiper', false);

        $dirty = '<p>Hello <script>alert(1)</script><a href="javascript:alert(1)">x</a><img src="/ok.jpg" onerror="alert(1)"></p>';
        $clean = app(HtmlSanitizer::class)->sanitize($dirty);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringContainsString('<p>', $clean);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.cms.pages.store'), [
                'title' => 'About us',
                'slug' => 'about-us',
                'body' => '<p>About <script>bad()</script>Rakhi Ki Dukan</p>',
                'is_published' => '1',
                'meta_title' => 'About',
                'meta_description' => 'About the store',
            ])
            ->assertRedirect();

        $page = CmsPage::query()->where('slug', 'about-us')->firstOrFail();
        $this->assertStringNotContainsString('<script', (string) $page->body);

        $this->get(route('pages.show', $page))
            ->assertOk()
            ->assertSee('About us')
            ->assertSee('Rakhi Ki Dukan');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.cms.blog.categories.store'), ['name' => 'Festivals'])
            ->assertRedirect();

        $category = BlogCategory::query()->where('slug', 'festivals')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.cms.blog.store'), [
                'title' => 'How to choose a rakhi',
                'slug' => 'how-to-choose-a-rakhi',
                'blog_category_id' => $category->id,
                'excerpt' => 'Tips',
                'body' => '<p>Safe <b>content</b><iframe src="evil"></iframe></p>',
                'is_published' => '1',
            ])
            ->assertRedirect();

        $post = BlogPost::query()->where('slug', 'how-to-choose-a-rakhi')->firstOrFail();
        $this->assertStringNotContainsString('<iframe', (string) $post->body);

        $this->get(route('blog.index'))->assertOk()->assertSee('How to choose a rakhi');
        $this->get(route('blog.show', $post))->assertOk()->assertSee('Safe');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.cms.menus.store'), [
                'name' => 'Footer help',
                'location' => 'footer',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $menu = Menu::query()->where('location', 'footer')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.cms.menus.items.store', $menu), [
                'label' => 'About',
                'url' => '/pages/about-us',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('About')
            ->assertSee('/pages/about-us');

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('about-us')
            ->assertSee('how-to-choose-a-rakhi');

        $this->get(route('robots'))
            ->assertOk()
            ->assertSee('Sitemap:')
            ->assertSee('Disallow: /admin');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.cms.homepage.store'), [
                'type' => 'blog',
                'title' => 'From the journal',
                'is_active' => '1',
                'sort_order' => 10,
                'config_json' => '{"limit":3}',
            ])
            ->assertRedirect();
    }

    public function test_header_menu_edits_drive_the_storefront_navbar(): void
    {
        $admin = $this->actingSuperAdmin();
        $this->seed(InternationalSeeder::class);
        $this->seed(CatalogueSeeder::class);

        $menu = Menu::query()->where('location', 'header')->firstOrFail();
        $item = MenuItem::query()->where('menu_id', $menu->id)->where('label', 'Designer rakhi')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.cms.menus.items.update', [$menu, $item]), [
                'label' => 'Designer threads',
                'route_name' => 'categories.show',
                'route_param' => 'designer-rakhi',
                'parent_id' => $item->parent_id,
                'sort_order' => 4,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Designer threads')
            ->assertSee('All gifts')
            ->assertSee('Rakhi');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.cms.menus.items.update', [$menu, $item]), [
                'label' => 'Designer threads',
                'route_name' => 'categories.show',
                'route_param' => 'designer-rakhi',
                'parent_id' => $item->parent_id,
                'sort_order' => 4,
            ])
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Designer threads');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.cms.menus.items.store', $menu), [
                'label' => 'Offers',
                'url' => '/search',
                'sort_order' => 9,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Offers')
            ->assertSee('/search');
    }
}
