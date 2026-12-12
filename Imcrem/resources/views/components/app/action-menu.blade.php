@props(['label' => 'Acciones'])
<div class="action-menu" data-action-menu>
    <button type="button" class="action-menu__trigger" aria-label="{{ $label }}" aria-expanded="false" data-action-trigger>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="12" cy="19" r="1.6"/></svg>
    </button>
    <div class="action-menu__panel" hidden data-action-panel>{{ $slot }}</div>
</div>
