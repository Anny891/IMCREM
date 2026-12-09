@props(['usuario'])

<aside class="app-sidebar" data-sidebar aria-label="Navegación principal">
    <div class="sidebar-head">
        <a class="sidebar-brand" href="{{ route('dashboard') }}" aria-label="IMCREM, inicio">
            <span class="brand-mark brand-mark--sidebar" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 17 17 6M9 6h8v8"/></svg></span>
            <span>IMCREM</span>
        </a>
        <span class="sidebar-caption">{{ ucfirst($usuario->rol) }}</span>
    </div>

    <nav class="sidebar-nav">
        <span class="nav-section-label">Plataforma</span>
        <a class="nav-link {{ request()->routeIs('dashboard.superadmin', 'dashboard') ? 'is-active' : '' }}" href="{{ route($usuario->rol === 'superadmin' ? 'dashboard.superadmin' : 'dashboard') }}">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m4 13 8-8 8 8M6 11v8h5v-5h2v5h5v-8"/></svg>
            <span>Inicio</span>
        </a>
        <span class="nav-section-label">Administración</span>
        @foreach ([['Empresas', 'building'], ['Usuarios', 'users'], ['Módulos', 'grid'], ['Bitácora', 'history'], ['Configuración', 'settings']] as [$label, $icon])
            <span class="nav-link nav-link--disabled" aria-disabled="true" title="Disponible en una etapa posterior">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg>
                <span>{{ $label }}</span>
                <small>Pendiente</small>
            </span>
        @endforeach
    </nav>

    <div class="sidebar-foot">
        <div class="sidebar-user">
            <span class="avatar avatar--sidebar">{{ strtoupper(substr($usuario->name, 0, 1)) }}</span>
            <span><strong>{{ $usuario->name }}</strong><small>{{ $usuario->username }}</small></span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="nav-link nav-link--logout" type="submit">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M10 5H5v14h5M14 8l4 4-4 4M9 12h9"/></svg>
                <span>Cerrar sesión</span>
            </button>
        </form>
    </div>
</aside>
