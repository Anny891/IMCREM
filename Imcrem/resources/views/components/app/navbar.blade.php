@props(['usuario', 'title'])

<header class="app-navbar">
    <div class="navbar-leading">
        <button class="icon-button" type="button" data-sidebar-toggle aria-label="Contraer menú" aria-expanded="true">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <div>
            <span class="navbar-kicker">IMCREM / {{ ucfirst($usuario->rol) }}</span>
            <h1 class="navbar-title">{{ $title }}</h1>
        </div>
    </div>
    <div class="navbar-user">
        <span class="avatar">{{ strtoupper(substr($usuario->name, 0, 1)) }}</span>
        <span class="navbar-user__copy"><strong>{{ $usuario->name }}</strong><small>{{ ucfirst($usuario->rol) }}</small></span>
        <span class="status-dot" title="Sesión activa" aria-label="Sesión activa"></span>
    </div>
</header>
