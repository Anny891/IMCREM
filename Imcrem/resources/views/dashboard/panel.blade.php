<x-app-layout :title="ucfirst($area)" :breadcrumbs="[ucfirst($area)]">
    <section class="dashboard-hero" aria-labelledby="dashboard-title">
        <div>
            <span class="eyebrow">Área {{ ucfirst($area) }}</span>
            <h2 id="dashboard-title">Hola, {{ $usuario->name }}</h2>
            <p>Tu acceso está activo. Esta pantalla será la entrada segura para los próximos módulos de IMCREM.</p>
        </div>
        <span class="hero-illustration" aria-hidden="true"><svg viewBox="0 0 160 100"><path d="M12 82h136M27 70l28-22 23 12 38-40 25 18"/><path d="m112 20 1 18 18-1"/></svg></span>
    </section>
    <section class="dashboard-columns" aria-label="Resumen de acceso">
        <article class="dashboard-panel"><span class="eyebrow">Rol actual</span><h3>{{ $usuario->rol }}</h3><p class="panel-muted">Permisos efectivos consultados desde la base de datos.</p></article>
        <article class="dashboard-panel"><span class="eyebrow">Empresa</span><h3>{{ $usuario->empresa?->nombre ?? 'Plataforma IMCREM' }}</h3><p class="panel-muted">{{ $usuario->empresa?->slug ?? 'Área de superadministración' }}</p></article>
    </section>
</x-app-layout>
