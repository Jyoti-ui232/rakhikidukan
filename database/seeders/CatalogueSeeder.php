<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductCountryAvailability;
use App\Models\ProductCountryPrice;
use App\Models\ProductImage;
use App\Models\ProductPrice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        if (Country::query()->doesntExist() || Currency::query()->doesntExist()) {
            $this->call(InternationalSeeder::class);
        }

        $placeholder = 'images/catalogue/placeholder.svg';
        $hero = 'images/catalogue/hero.svg';
        $now = Carbon::now();
        $india = Country::query()->where('iso2', 'IN')->first();
        $inr = Currency::query()->where('code', 'INR')->first();

        $categoryDefs = [
            ['name' => 'Designer rakhi', 'slug' => 'designer-rakhi', 'group_key' => 'rakhi', 'featured' => true],
            ['name' => 'Kids rakhi', 'slug' => 'kids-rakhi', 'group_key' => 'rakhi', 'featured' => true],
            ['name' => 'Lumba rakhi', 'slug' => 'lumba-rakhi', 'group_key' => 'rakhi', 'featured' => false],
            ['name' => 'Bhaiya and bhabhi sets', 'slug' => 'bhaiya-bhabhi-sets', 'group_key' => 'rakhi', 'featured' => true],
            ['name' => 'Sweets', 'slug' => 'sweets', 'group_key' => 'gift-combos', 'featured' => true],
            ['name' => 'Dry fruits', 'slug' => 'dry-fruits', 'group_key' => 'gift-combos', 'featured' => false],
            ['name' => 'Chocolates', 'slug' => 'chocolates', 'group_key' => 'gift-combos', 'featured' => true],
            ['name' => 'Personalised gifts', 'slug' => 'personalised-gifts', 'group_key' => 'gift-combos', 'featured' => false],
            ['name' => 'Brother', 'slug' => 'for-brother', 'group_key' => 'by-relation', 'featured' => true],
            ['name' => 'Sister', 'slug' => 'for-sister', 'group_key' => 'by-relation', 'featured' => false],
            ['name' => 'Bhabhi', 'slug' => 'for-bhabhi', 'group_key' => 'by-relation', 'featured' => false],
            ['name' => 'Kids', 'slug' => 'for-kids', 'group_key' => 'by-relation', 'featured' => true],
            ['name' => 'Raksha Bandhan', 'slug' => 'raksha-bandhan', 'group_key' => 'festivals', 'featured' => true],
            ['name' => 'Diwali', 'slug' => 'diwali', 'group_key' => 'festivals', 'featured' => true],
            ['name' => 'Bhai Dooj', 'slug' => 'bhai-dooj', 'group_key' => 'festivals', 'featured' => false],
        ];

        $categories = [];
        foreach ($categoryDefs as $index => $def) {
            $categories[$def['slug']] = Category::query()->updateOrCreate(
                ['slug' => $def['slug']],
                [
                    'name' => $def['name'],
                    'description' => $def['name'].' gifts from Rakhi Ki Dukan.',
                    'group_key' => $def['group_key'],
                    'image' => $placeholder,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'is_featured' => $def['featured'],
                    'meta_title' => $def['name'].' | Rakhi Ki Dukan',
                    'meta_description' => 'Browse '.$def['name'].' at Rakhi Ki Dukan.',
                ]
            );
        }

        Banner::query()->updateOrCreate(
            ['title' => 'Send rakhi with care'],
            [
                'subtitle' => 'Curated threads and combos for India, priced in INR.',
                'desktop_image' => $hero,
                'mobile_image' => $hero,
                'url' => '/catalogue',
                'button_text' => 'Shop gifts',
                'country_iso2' => 'IN',
                'is_active' => true,
                'sort_order' => 1,
                'starts_at' => null,
                'ends_at' => null,
            ]
        );

        Banner::query()->updateOrCreate(
            ['title' => 'Festival gift combos'],
            [
                'subtitle' => 'Sweets, dry fruits, and personalised sets ready to browse.',
                'desktop_image' => $hero,
                'mobile_image' => $hero,
                'url' => '/categories/raksha-bandhan',
                'button_text' => 'Explore festival picks',
                'country_iso2' => null,
                'is_active' => true,
                'sort_order' => 2,
                'starts_at' => null,
                'ends_at' => null,
            ]
        );

        $products = [
            [
                'name' => 'Pearl Thread Designer Rakhi',
                'sku' => 'RKD-RK-001',
                'short' => 'Hand-finished pearl accents on a soft maroon thread.',
                'price' => 299,
                'sale' => 249,
                'cats' => ['designer-rakhi', 'raksha-bandhan', 'for-brother'],
                'flags' => ['is_featured' => true, 'is_bestseller' => true, 'is_trending' => true, 'is_new' => false],
                'sales' => 120,
            ],
            [
                'name' => 'Kundan Classic Rakhi',
                'sku' => 'RKD-RK-002',
                'short' => 'Traditional kundan centre with golden beads.',
                'price' => 349,
                'sale' => null,
                'cats' => ['designer-rakhi', 'raksha-bandhan'],
                'flags' => ['is_featured' => true, 'is_bestseller' => true, 'is_trending' => false, 'is_new' => false],
                'sales' => 98,
            ],
            [
                'name' => 'Cartoon Kids Rakhi Pair',
                'sku' => 'RKD-RK-003',
                'short' => 'Playful pair designed for younger siblings.',
                'price' => 199,
                'sale' => null,
                'cats' => ['kids-rakhi', 'for-kids', 'raksha-bandhan'],
                'flags' => ['is_featured' => false, 'is_bestseller' => true, 'is_trending' => true, 'is_new' => true],
                'sales' => 86,
            ],
            [
                'name' => 'Silk Lumba Rakhi',
                'sku' => 'RKD-RK-004',
                'short' => 'Soft silk lumba thread with amber beads.',
                'price' => 279,
                'sale' => 229,
                'cats' => ['lumba-rakhi', 'for-bhabhi', 'bhai-dooj'],
                'flags' => ['is_featured' => false, 'is_bestseller' => false, 'is_trending' => true, 'is_new' => false],
                'sales' => 64,
            ],
            [
                'name' => 'Bhaiya Bhabhi Gift Set',
                'sku' => 'RKD-ST-001',
                'short' => 'Paired rakhi set with a keepsake pouch.',
                'price' => 599,
                'sale' => 549,
                'cats' => ['bhaiya-bhabhi-sets', 'for-brother', 'for-bhabhi'],
                'flags' => ['is_featured' => true, 'is_bestseller' => true, 'is_trending' => false, 'is_new' => true],
                'sales' => 77,
            ],
            [
                'name' => 'Assorted Mithai Box',
                'sku' => 'RKD-GF-001',
                'short' => 'Festive sweets box for family celebrations.',
                'price' => 699,
                'sale' => null,
                'cats' => ['sweets', 'raksha-bandhan', 'diwali'],
                'flags' => ['is_featured' => true, 'is_bestseller' => true, 'is_trending' => true, 'is_new' => false],
                'sales' => 140,
            ],
            [
                'name' => 'Premium Dry Fruit Tray',
                'sku' => 'RKD-GF-002',
                'short' => 'Roasted nuts and raisins in a gift tray.',
                'price' => 899,
                'sale' => 799,
                'cats' => ['dry-fruits', 'diwali', 'for-brother'],
                'flags' => ['is_featured' => true, 'is_bestseller' => false, 'is_trending' => true, 'is_new' => true],
                'sales' => 55,
            ],
            [
                'name' => 'Chocolate Celebration Pack',
                'sku' => 'RKD-GF-003',
                'short' => 'Assorted chocolates for siblings and kids.',
                'price' => 449,
                'sale' => null,
                'cats' => ['chocolates', 'for-kids', 'for-sister'],
                'flags' => ['is_featured' => false, 'is_bestseller' => true, 'is_trending' => false, 'is_new' => true],
                'sales' => 91,
            ],
            [
                'name' => 'Personalised Name Mug Combo',
                'sku' => 'RKD-GF-004',
                'short' => 'Name mug with a matching greeting card.',
                'price' => 529,
                'sale' => 479,
                'cats' => ['personalised-gifts', 'for-sister', 'for-brother'],
                'flags' => ['is_featured' => true, 'is_bestseller' => false, 'is_trending' => true, 'is_new' => true],
                'sales' => 48,
            ],
            [
                'name' => 'Diwali Lights Hamper',
                'sku' => 'RKD-FV-001',
                'short' => 'Warm lights and sweets for Diwali gifting.',
                'price' => 999,
                'sale' => null,
                'cats' => ['diwali', 'sweets', 'personalised-gifts'],
                'flags' => ['is_featured' => true, 'is_bestseller' => false, 'is_trending' => true, 'is_new' => false],
                'sales' => 33,
            ],
            [
                'name' => 'Bhai Dooj Sweet Duo',
                'sku' => 'RKD-FV-002',
                'short' => 'Compact sweets duo for Bhai Dooj visits.',
                'price' => 399,
                'sale' => 349,
                'cats' => ['bhai-dooj', 'sweets', 'for-brother'],
                'flags' => ['is_featured' => false, 'is_bestseller' => false, 'is_trending' => false, 'is_new' => true],
                'sales' => 22,
            ],
            [
                'name' => 'Sacred Thread Keepsake',
                'sku' => 'RKD-RK-005',
                'short' => 'Simple sacred thread with a brass charm.',
                'price' => 159,
                'sale' => null,
                'cats' => ['designer-rakhi', 'for-brother', 'raksha-bandhan'],
                'flags' => ['is_featured' => false, 'is_bestseller' => true, 'is_trending' => false, 'is_new' => false],
                'sales' => 150,
            ],
        ];

        foreach ($products as $index => $def) {
            $slug = Str::slug($def['name']);
            $product = Product::query()->updateOrCreate(
                ['slug' => $slug],
                array_merge([
                    'name' => $def['name'],
                    'sku' => $def['sku'],
                    'short_description' => $def['short'],
                    'description' => $def['short'].' Prepared for storefront demonstration at Rakhi Ki Dukan.',
                    'gift_wrap_available' => true,
                    'stock_qty' => 50,
                    'sales_count' => $def['sales'],
                    'is_active' => true,
                    'meta_title' => $def['name'].' | Rakhi Ki Dukan',
                    'meta_description' => $def['short'],
                    'published_at' => $now->copy()->subDays(count($products) - $index),
                ], $def['flags'])
            );

            ProductImage::query()->updateOrCreate(
                ['product_id' => $product->id, 'is_primary' => true],
                [
                    'path' => $placeholder,
                    'alt' => $def['name'],
                    'sort_order' => 1,
                ]
            );

            ProductImage::query()->updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 2],
                [
                    'path' => $placeholder,
                    'alt' => $def['name'].' detail',
                    'is_primary' => false,
                ]
            );

            ProductPrice::query()->updateOrCreate(
                [
                    'product_id' => $product->id,
                    'country_iso2' => 'IN',
                ],
                [
                    'currency_code' => 'INR',
                    'regular_price' => $def['price'],
                    'sale_price' => $def['sale'],
                    'sale_starts_at' => $def['sale'] ? $now->copy()->subDay() : null,
                    'sale_ends_at' => $def['sale'] ? $now->copy()->addMonths(2) : null,
                ]
            );

            if ($india && $inr) {
                ProductCountryPrice::query()->updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'country_id' => $india->id,
                    ],
                    [
                        'currency_id' => $inr->id,
                        'regular_price' => $def['price'],
                        'sale_price' => $def['sale'],
                        'sale_starts_at' => $def['sale'] ? $now->copy()->subDay() : null,
                        'sale_ends_at' => $def['sale'] ? $now->copy()->addMonths(2) : null,
                    ]
                );

                ProductCountryAvailability::query()->updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'country_id' => $india->id,
                    ],
                    ['is_available' => true]
                );
            }

            $sync = [];
            foreach ($def['cats'] as $order => $catSlug) {
                if (! isset($categories[$catSlug])) {
                    continue;
                }
                $sync[$categories[$catSlug]->id] = ['sort_order' => $order + 1];
            }
            $product->categories()->sync($sync);
        }

        InternationalSeeder::seedDemoCountryPrices();
        $this->seedHeaderMenu();
    }

    public function seedHeaderMenu(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('menus') || ! \Illuminate\Support\Facades\Schema::hasTable('menu_items')) {
            return;
        }

        $menu = \App\Models\Menu::query()->firstOrCreate(
            ['location' => 'header'],
            ['name' => 'Main navigation', 'is_active' => true],
        );

        if ($menu->allItems()->exists()) {
            return;
        }

        $sort = 0;

        \App\Models\MenuItem::query()->create([
            'menu_id' => $menu->id,
            'label' => 'All gifts',
            'route_name' => 'catalogue.index',
            'sort_order' => $sort++,
            'is_active' => true,
        ]);

        foreach (config('storefront.menu', []) as $group) {
            $parent = \App\Models\MenuItem::query()->create([
                'menu_id' => $menu->id,
                'label' => $group['label'],
                'sort_order' => $sort++,
                'is_active' => true,
            ]);

            $childSort = 0;
            foreach ($group['items'] ?? [] as $item) {
                if (empty($item['slug']) || empty($item['label'])) {
                    continue;
                }

                \App\Models\MenuItem::query()->create([
                    'menu_id' => $menu->id,
                    'parent_id' => $parent->id,
                    'label' => $item['label'],
                    'route_name' => 'categories.show',
                    'route_param' => $item['slug'],
                    'sort_order' => $childSort++,
                    'is_active' => true,
                ]);
            }
        }
    }
}
