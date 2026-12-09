@props(['title', 'message'])

<div class="empty-state">
    <span class="empty-state__icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M4 6h16v13H4zM8 6V4h8v2M8 11h8M8 15h5"/></svg>
    </span>
    <strong>{{ $title }}</strong>
    <span>{{ $message }}</span>
</div>
