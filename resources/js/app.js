import './bootstrap';
import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';
import Swiper from 'swiper';
import { Autoplay, Navigation, Pagination, A11y } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

window.bootstrap = bootstrap;
window.Alpine = Alpine;

function initHeroSwiper() {
    const root = document.querySelector('[data-rkd-hero-swiper]');
    if (!root || root.dataset.rkdHeroReady === '1') {
        return;
    }

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const slideCount = root.querySelectorAll('.swiper-slide').length;

    const swiper = new Swiper(root, {
        modules: [Autoplay, Navigation, Pagination, A11y],
        loop: slideCount > 1,
        speed: 800,
        grabCursor: true,
        watchOverflow: true,
        autoplay: prefersReducedMotion || slideCount < 2
            ? false
            : {
                delay: 4500,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
        navigation: {
            nextEl: root.querySelector('.swiper-button-next'),
            prevEl: root.querySelector('.swiper-button-prev'),
        },
        pagination: {
            el: root.querySelector('.swiper-pagination'),
            clickable: true,
        },
        a11y: {
            enabled: true,
        },
    });

    root.dataset.rkdHeroReady = '1';
    root._rkdSwiper = swiper;
}

function initDesktopNav() {
    document.querySelectorAll('.rkd-nav-hover .rkd-mega').forEach((mega) => {
        const toggle = mega.querySelector('.rkd-mega-toggle');
        if (!toggle) {
            return;
        }

        const setOpen = (open) => {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        mega.addEventListener('mouseenter', () => setOpen(true));
        mega.addEventListener('mouseleave', () => setOpen(false));
        mega.addEventListener('focusin', () => setOpen(true));
        mega.addEventListener('focusout', (event) => {
            if (!mega.contains(event.relatedTarget)) {
                setOpen(false);
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initHeroSwiper();
    initDesktopNav();
});

window.rkdSearch = function rkdSearch({ suggestionsUrl, initialQuery = '', popular = [] }) {
    return {
        suggestionsUrl,
        query: initialQuery || '',
        suggestions: [],
        popular,
        open: false,
        loading: false,
        activeIndex: -1,
        searchUrl: '',
        controller: null,

        openPanel() {
            this.open = true;
            if (this.query.trim().length >= 2) {
                this.fetchSuggestions();
            }
        },

        close() {
            this.open = false;
            this.activeIndex = -1;
        },

        async fetchSuggestions() {
            const term = this.query.trim();

            if (term.length < 2) {
                this.suggestions = [];
                this.loading = false;
                this.searchUrl = '';
                this.open = true;
                return;
            }

            this.loading = true;
            this.open = true;

            if (this.controller) {
                this.controller.abort();
            }

            this.controller = new AbortController();

            try {
                const url = new URL(this.suggestionsUrl, window.location.origin);
                url.searchParams.set('q', term);

                const response = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: this.controller.signal,
                });

                if (!response.ok) {
                    throw new Error('Suggestion request failed');
                }

                const payload = await response.json();
                this.suggestions = Array.isArray(payload.suggestions) ? payload.suggestions : [];
                this.searchUrl = payload.search_url || `${window.location.origin}/search?q=${encodeURIComponent(term)}`;
                this.activeIndex = -1;
            } catch (error) {
                if (error?.name !== 'AbortError') {
                    this.suggestions = [];
                }
            } finally {
                this.loading = false;
            }
        },

        highlight(delta) {
            if (!this.suggestions.length) {
                return;
            }

            const max = this.suggestions.length - 1;
            let next = this.activeIndex + delta;

            if (next < 0) {
                next = max;
            } else if (next > max) {
                next = 0;
            }

            this.activeIndex = next;
        },

        chooseHighlighted(event) {
            if (this.activeIndex < 0 || !this.suggestions[this.activeIndex]) {
                return;
            }

            event.preventDefault();
            window.location.href = this.suggestions[this.activeIndex].url;
        },
    };
};

Alpine.start();
