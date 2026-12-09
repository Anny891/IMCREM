<x-app-layout title="Superadministración" :breadcrumbs="['Superadministración']">
    <section class="dashboard-hero" aria-labelledby="dashboard-title">
        <div>
            <span class="eyebrow">Panel de plataforma</span>
            <h2 id="dashboard-title">¡Hola, Superadministrador!</h2>
            <p>Gestiona y supervisa el crecimiento de IMCREM desde un solo lugar.</p>
        </div>
        <span class="hero-illustration" aria-hidden="true">
            <svg viewBox="0 0 160 100"><path d="M12 82h136M27 70l28-22 23 12 38-40 25 18"/><path d="m112 20 1 18 18-1"/><circle cx="55" cy="48" r="5"/><circle cx="78" cy="60" r="5"/><circle cx="116" cy="20" r="5"/></svg>
        </span>
    </section>

    <section class="stats-grid" aria-label="Indicadores de la plataforma">
        <x-app.stat-card label="Empresas registradas" :value="$indicadores['empresas_total']" icon="building" />
        <x-app.stat-card label="Empresas activas" :value="$indicadores['empresas_activas']" tone="green" icon="check" />
        <x-app.stat-card label="Empresas inactivas" :value="$indicadores['empresas_inactivas']" tone="yellow" icon="pause" />
        <x-app.stat-card label="Usuarios registrados" :value="$indicadores['usuarios_total']" tone="purple" icon="users" />
        <x-app.stat-card label="Módulos activos" :value="$indicadores['modulos_activos']" tone="red" icon="grid" />
    </section>

    <section class="dashboard-columns">
        <article class="dashboard-panel" aria-labelledby="status-title">
            <div class="panel-heading"><div><span class="eyebrow">Estado general</span><h3 id="status-title">Estado de empresas</h3></div><span class="panel-badge">{{ $indicadores['empresas_total'] }} total</span></div>
            @php($totalEmpresas = $indicadores['empresas_total'])
            @php($activePercent = $totalEmpresas > 0 ? round(($indicadores['empresas_activas'] / $totalEmpresas) * 100) : 0)
            <div class="status-summary"><strong>{{ $activePercent }}%</strong><span>de empresas activas</span></div>
            <div class="status-bar" aria-label="{{ $activePercent }} por ciento activas"><span style="width: {{ $activePercent }}%"></span></div>
            <div class="legend-row"><span><i class="legend-dot legend-dot--green"></i>Activas <strong>{{ $indicadores['empresas_activas'] }}</strong></span><span><i class="legend-dot legend-dot--yellow"></i>Inactivas <strong>{{ $indicadores['empresas_inactivas'] }}</strong></span></div>
        </article>

        <article class="dashboard-panel" aria-labelledby="quick-title">
            <div class="panel-heading"><div><span class="eyebrow">Próximamente</span><h3 id="quick-title">Gestión de plataforma</h3></div></div>
            <div class="quick-list"><span><i class="quick-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></i>Registrar empresa <small>Pendiente</small></span><span><i class="quick-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></i>Administrar usuarios <small>Pendiente</small></span><span><i class="quick-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></i>Configurar módulos <small>Pendiente</small></span></div>
        </article>
    </section>

    <section class="dashboard-panel recent-panel" aria-labelledby="recent-title">
        <div class="panel-heading"><div><span class="eyebrow">Actividad de la plataforma</span><h3 id="recent-title">Empresas recientes</h3></div><span class="panel-caption">Últimos 5 registros</span></div>
        @if ($empresasRecientes->isEmpty())
            <x-app.empty-state title="Aún no hay empresas registradas" message="Las empresas nuevas aparecerán aquí cuando se habilite su gestión." />
        @else
            <div class="recent-table-wrap"><table class="recent-table"><thead><tr><th>Empresa</th><th>Rubro</th><th>Municipio</th><th>Estado</th><th>Registro</th></tr></thead><tbody>
                @foreach ($empresasRecientes as $empresa)
                    <tr><td><strong>{{ $empresa->nombre }}</strong></td><td>{{ $empresa->rubro }}</td><td>{{ $empresa->municipio }}</td><td><x-app.status-badge :active="$empresa->estado" /></td><td>{{ $empresa->created_at?->format('d/m/Y') }}</td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
</x-app-layout>
