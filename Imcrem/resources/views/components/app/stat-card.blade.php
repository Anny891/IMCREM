@props(['label', 'value', 'tone' => 'blue', 'icon' => 'chart'])

<article class="stat-card stat-card--{{ $tone }}">
    <div class="stat-card__top">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 19V5m0 14h16M7 16v-4m4 4V8m4 8v-6m4 6V4"/></svg>
        </span>
        <span class="stat-card__trend">Actual</span>
    </div>
    <span class="stat-card__label">{{ $label }}</span>
    <strong class="stat-card__value">{{ number_format($value) }}</strong>
</article>
