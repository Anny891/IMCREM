@props(['active'])

<span class="status-badge status-badge--{{ $active ? 'active' : 'inactive' }}">
    <span aria-hidden="true"></span>{{ $active ? 'Activa' : 'Inactiva' }}
</span>
