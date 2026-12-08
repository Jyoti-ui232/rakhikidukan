@props(['id'])

@php
    $suggestionsUrl = route('search.suggestions');
    $popular = $storefront['popular_searches'] ?? [];
@endphp

<div
    class="rkd-search-wrap"
    x-data="rkdSearch({
        suggestionsUrl: @js($suggestionsUrl),
        initialQuery: @js((string) request('q')),
        popular: @js($popular),
    })"
    @keydown.escape.window="close()"
>
    <form method="GET" action="{{ route('search') }}" class="rkd-search" role="search" @submit="close()">
        <label class="visually-hidden" for="{{ $id }}">Search gifts</label>
        <input
            id="{{ $id }}"
            name="q"
            type="search"
            class="form-control"
            placeholder="Search gifts"
            maxlength="100"
            autocomplete="off"
            aria-autocomplete="list"
            :aria-expanded="open"
            aria-controls="{{ $id }}-suggestions"
            x-model="query"
            @input.debounce.250ms="fetchSuggestions()"
            @focus="openPanel()"
            @keydown.arrow-down.prevent="highlight(1)"
            @keydown.arrow-up.prevent="highlight(-1)"
            @keydown.enter="chooseHighlighted($event)"
        >
        <button type="submit" class="rkd-search-submit" aria-label="Search">
            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="M16 16.5 20.5 21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </button>
    </form>

    <div
        id="{{ $id }}-suggestions"
        class="rkd-search-panel"
        x-show="open"
        x-cloak
        @mousedown.outside="close()"
        role="listbox"
        :aria-label="'Search suggestions'"
    >
        <template x-if="loading">
            <p class="rkd-search-panel-note mb-0">Looking for gifts…</p>
        </template>

        <template x-if="!loading && suggestions.length">
            <ul class="rkd-search-list list-unstyled mb-0">
                <template x-for="(item, index) in suggestions" :key="item.url + item.label">
                    <li>
                        <a
                            class="rkd-search-option"
                            :href="item.url"
                            role="option"
                            :aria-selected="index === activeIndex"
                            :class="{ 'is-active': index === activeIndex }"
                            @mouseenter="activeIndex = index"
                            @click="close()"
                        >
                            <span class="fw-semibold" x-text="item.label"></span>
                            <span class="small text-secondary" x-text="item.meta || (item.type === 'category' ? 'Category' : 'Gift')"></span>
                        </a>
                    </li>
                </template>
            </ul>
        </template>

        <template x-if="!loading && query.trim().length >= 2 && suggestions.length === 0">
            <div class="rkd-search-panel-note">
                <p class="mb-2">No quick matches. Search the full catalogue.</p>
                <a class="fw-semibold" :href="searchUrl" @click="close()">Search for “<span x-text="query.trim()"></span>”</a>
            </div>
        </template>

        <template x-if="!loading && query.trim().length < 2 && popular.length">
            <div class="rkd-search-panel-note">
                <p class="small text-uppercase fw-semibold mb-2" style="color: var(--rkd-maroon); letter-spacing: 0.05em;">Popular searches</p>
                <div class="d-flex flex-wrap gap-2">
                    <template x-for="term in popular" :key="term">
                        <a class="rkd-search-chip" :href="'{{ route('search') }}?q=' + encodeURIComponent(term)" @click="close()" x-text="term"></a>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
