<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Announcement
    |--------------------------------------------------------------------------
    |
    | One message for the bar above the header. Phase 9 will move this into
    | the CMS. It is not a product promotion and does not invent a discount.
    |
    */

    'announcement' => [
        'enabled' => true,
        'message' => 'Rakhi and gifts are prepared for delivery in India, with prices shown in INR.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Navigation structure
    |--------------------------------------------------------------------------
    |
    | Menu groups map to category group_key values. Each item slug must match
    | an active category slug once the catalogue seeder has run.
    |
    */

    'menu' => [
        [
            'label' => 'Rakhi',
            'group_key' => 'rakhi',
            'items' => [
                ['label' => 'Designer rakhi', 'slug' => 'designer-rakhi'],
                ['label' => 'Kids rakhi', 'slug' => 'kids-rakhi'],
                ['label' => 'Lumba rakhi', 'slug' => 'lumba-rakhi'],
                ['label' => 'Bhaiya and bhabhi sets', 'slug' => 'bhaiya-bhabhi-sets'],
            ],
        ],
        [
            'label' => 'Gift combos',
            'group_key' => 'gift-combos',
            'items' => [
                ['label' => 'Sweets', 'slug' => 'sweets'],
                ['label' => 'Dry fruits', 'slug' => 'dry-fruits'],
                ['label' => 'Chocolates', 'slug' => 'chocolates'],
                ['label' => 'Personalised gifts', 'slug' => 'personalised-gifts'],
            ],
        ],
        [
            'label' => 'By relation',
            'group_key' => 'by-relation',
            'items' => [
                ['label' => 'Brother', 'slug' => 'for-brother'],
                ['label' => 'Sister', 'slug' => 'for-sister'],
                ['label' => 'Bhabhi', 'slug' => 'for-bhabhi'],
                ['label' => 'Kids', 'slug' => 'for-kids'],
            ],
        ],
        [
            'label' => 'Festivals',
            'group_key' => 'festivals',
            'items' => [
                ['label' => 'Raksha Bandhan', 'slug' => 'raksha-bandhan'],
                ['label' => 'Diwali', 'slug' => 'diwali'],
                ['label' => 'Bhai Dooj', 'slug' => 'bhai-dooj'],
            ],
        ],
    ],

    'homepage' => [
        'limits' => [
            'featured_categories' => 8,
            'bestsellers' => 8,
            'trending' => 8,
            'new_arrivals' => 8,
            'festival_categories' => 6,
            'occasion_categories' => 6,
            'promos' => 4,
        ],
        'copy' => [
            'hero_fallback_title' => 'Send rakhi with care',
            'hero_fallback_text' => 'Curated threads and gift combos for India, with prices shown in the currency you select.',
            'bestsellers' => 'Best sellers',
            'trending' => 'Trending now',
            'new_arrivals' => 'New arrivals',
            'recently_viewed' => 'Recently viewed',
            'festivals' => 'Festival collections',
            'occasions' => 'Gifts by relation',
            'promos' => 'Featured gifts',
            'newsletter' => 'Festival reminders and gift ideas',
            'newsletter_help' => 'Leave your email for seasonal notes from Rakhi Ki Dukan. No purchase required.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Product discovery (Phase 4)
    |--------------------------------------------------------------------------
    |
    | Popular searches power empty-state chips and suggestion fallbacks.
    | Wishlist and recently viewed stay session-based until account sync
    | lands with later customer account work.
    |
    */

    'discovery' => [
        'wishlist_limit' => 48,
        'recently_viewed_limit' => 8,
        'popular_searches' => [
            'designer rakhi',
            'mithai',
            'kids rakhi',
            'dry fruits',
            'personalised',
            'chocolates',
        ],
    ],

    'contact_email' => env('STORE_CONTACT_EMAIL'),

    /*
    | Social profiles render only when a URL is set. Empty values stay hidden.
    */
    'social' => [
        ['label' => 'Instagram', 'url' => env('STORE_SOCIAL_INSTAGRAM')],
        ['label' => 'Facebook', 'url' => env('STORE_SOCIAL_FACEBOOK')],
        ['label' => 'YouTube', 'url' => env('STORE_SOCIAL_YOUTUBE')],
    ],

];
