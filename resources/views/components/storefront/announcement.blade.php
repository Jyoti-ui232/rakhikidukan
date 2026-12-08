@if (($storefront['announcement']['enabled'] ?? false) && filled($storefront['announcement']['message'] ?? null))
    <div
        class="rkd-announcement"
        x-data="{ show: true }"
        x-init="show = localStorage.getItem('rkd-announce') !== 'off'"
        x-show="show"
        role="region"
        aria-label="Announcement"
    >
        <div class="container py-1 d-flex align-items-center justify-content-between gap-2">
            <p class="rkd-announcement-message mb-0 flex-grow-1">{{ $storefront['announcement']['message'] }}</p>
            <button
                type="button"
                class="btn-close btn-close-white rkd-announcement-close"
                aria-label="Dismiss announcement"
                @click="show = false; localStorage.setItem('rkd-announce', 'off')"
            ></button>
        </div>
    </div>
@endif
