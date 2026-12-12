@props(['usuario', 'empresa' => null])
@php($navigation = app(\App\Services\BusinessNavigationService::class)->for($usuario))
@php($initials = collect(preg_split('/\s+/', trim($empresa?->nombre ?? 'IMCREM')))->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode(''))

<aside class="app-sidebar" data-sidebar aria-label="Navegación principal">
    <div class="sidebar-head">
        <a class="sidebar-brand" href="{{ route('dashboard') }}" aria-label="IMCREM, inicio">
            <span class="brand-mark brand-mark--sidebar" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 17 17 6M9 6h8v8"/></svg></span>
            <span>IMCREM</span>
        </a>
        <span class="sidebar-caption">{{ ucfirst($usuario->rol) }}</span>
        @if ($empresa)
            <div class="sidebar-company">
                @if ($empresa->logo)
                    <img src="{{ asset('storage/'.$empresa->logo) }}" alt="Logotipo de {{ $empresa->nombre }}">
                @else
                    <span class="avatar avatar--company">{{ strtoupper($initials) }}</span>
                @endif
                <span><strong>{{ $empresa->nombre }}</strong><small>{{ $usuario->rol === 'admin' ? 'Administración empresarial' : 'Panel operativo' }}</small></span>
            </div>
        @endif
    </div>

    <nav class="sidebar-nav">
        <span class="nav-section-label">Plataforma</span>
        <a class="nav-link {{ request()->routeIs('dashboard.superadmin', 'dashboard', 'dashboard.business', 'dashboard.operations') ? 'is-active' : '' }}" href="{{ route($usuario->rol === 'superadmin' ? 'dashboard.superadmin' : ($usuario->rol === 'admin' ? 'dashboard.business' : 'dashboard.operations')) }}">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m4 13 8-8 8 8M6 11v8h5v-5h2v5h5v-8"/></svg><span>Inicio</span>
        </a>
        @if (isset($navigation['platform']))
            <span class="nav-section-label">Administración</span>
            @foreach ($navigation['platform'] as $item)
                <a class="nav-link {{ request()->routeIs($item['route']) ? 'is-active' : '' }}" href="{{ route($item['route']) }}">
                    <x-app.nav-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        @else
            @foreach ($navigation['business'] as $group => $items)
                @if ($items)
                    <span class="nav-section-label">{{ $group }}</span>
                    @foreach ($items as $item)
                        @if (isset($item['children']))
                            @php($childActive = collect($item['children'])->contains(fn ($child) => request()->routeIs($child['route'])) )
                            <details class="nav-group" data-nav-group @if ($childActive) open @endif>
                                <summary class="nav-link nav-group__summary {{ $childActive ? 'is-active' : '' }}"><x-app.nav-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span><svg class="nav-group__chevron" aria-hidden="true" viewBox="0 0 24 24"><path d="m7 9 5 5 5-5" /></svg></summary>
                                <div class="nav-submenu">
                                    @foreach ($item['children'] as $child)
                                        <a class="nav-link nav-submenu__link {{ request()->routeIs($child['route']) ? 'is-active' : '' }}" href="{{ route($child['route']) }}"><x-app.nav-icon :name="$child['icon']" /><span>{{ $child['label'] }}</span></a>
                                    @endforeach
                                </div>
                            </details>
                        @elseif ($item['route'])
                            <a class="nav-link {{ request()->routeIs($item['route']) ? 'is-active' : '' }}" href="{{ route($item['route']) }}"><x-app.nav-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span></a>
                        @else
                            <span class="nav-link nav-link--disabled" aria-disabled="true" title="Disponible próximamente"><x-app.nav-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span><small>Próximamente</small></span>
                        @endif
                    @endforeach
                @endif
            @endforeach
            <span class="nav-section-label">Preferencias</span>
            @foreach ($navigation['preferences'] as $item)
                @if ($item['allowed'])
                    <a class="nav-link {{ request()->routeIs($item['route']) ? 'is-active' : '' }}" href="{{ route($item['route']) }}">
                        <x-app.nav-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach
        @endif
    </nav>

    <div class="sidebar-foot">
        <div class="sidebar-user"><span class="avatar avatar--sidebar">{{ strtoupper(substr($usuario->name, 0, 1)) }}</span><span><strong>{{ $usuario->name }}</strong><small>{{ $usuario->username }} · {{ ucfirst($usuario->rol) }}</small></span></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="nav-link nav-link--logout" type="submit"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M10 5H5v14h5M14 8l4 4-4 4M9 12h9"/></svg><span>Cerrar sesión</span></button>
        </form>
    </div>
</aside>
