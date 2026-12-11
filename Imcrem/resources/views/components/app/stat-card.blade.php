@props(['label', 'value', 'tone' => 'blue', 'icon' => 'chart'])

<article class="stat-card stat-card--{{ $tone }}">
    <div class="stat-card__top">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24">@switch($icon) @case('building')<path d="M4 20h16M6 20V5l6-2 6 2v15M9 8h1m4 0h1M9 12h1m4 0h1M9 16h1m4 0h1"/>@break @case('users')<path d="M16 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M9.5 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm5.5-7a4 4 0 0 1 0 7.7M17 14a4 4 0 0 1 4 4v2"/>@break @case('check')<path d="m5 12 4 4L19 6"/>@break @case('pause')<path d="M8 5v14M16 5v14"/>@break @default<path d="M4 19V5m0 14h16M7 16v-4m4 4V8m4 8v-6m4 6V4"/>@endswitch</svg>
        </span>
    </div>
    <span class="stat-card__label">{{ $label }}</span>
    <strong class="stat-card__value">{{ number_format($value) }}</strong>
</article>
