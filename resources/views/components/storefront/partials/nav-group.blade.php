@php
    $children = $group['children'] ?? [];
    $url = $group['url'] ?? null;
    if ($url === '#' || $url === '') {
        $url = null;
    }
@endphp
@if (count($children) === 0)
    <a class="rkd-nav-link" href="{{ $url ?: route('catalogue.index') }}">{{ $group['label'] }}</a>
@elseif ($mode === 'tap')
    <details class="rkd-mega">
        <summary>
            {{ $group['label'] }}
            <span class="rkd-nav-caret" aria-hidden="true"></span>
        </summary>
        <div class="rkd-mega-panel">
            @if ($url)
                <a class="rkd-mega-note d-inline-block" href="{{ $url }}">{{ $group['label'] }}</a>
            @endif
            <ul class="rkd-mega-list">
                @foreach ($children as $child)
                    <li><a href="{{ $child['url'] }}">{{ $child['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
    </details>
@else
    <div class="rkd-mega">
        @if ($url)
            <a class="rkd-mega-toggle" href="{{ $url }}" aria-haspopup="true" aria-expanded="false">
                {{ $group['label'] }}
                <span class="rkd-nav-caret" aria-hidden="true"></span>
            </a>
        @else
            <button type="button" class="rkd-mega-toggle" aria-haspopup="true" aria-expanded="false">
                {{ $group['label'] }}
                <span class="rkd-nav-caret" aria-hidden="true"></span>
            </button>
        @endif
        <div class="rkd-mega-panel">
            <ul class="rkd-mega-list">
                @foreach ($children as $child)
                    <li><a href="{{ $child['url'] }}">{{ $child['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
