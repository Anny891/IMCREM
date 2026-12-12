<x-app-layout title="Nóminas" :breadcrumbs="['Administración','Nóminas']">
<link rel="stylesheet" href="{{ asset('css/nominas.css') }}">
<link rel="stylesheet" href="{{ asset('css/nominas-premium.css') }}">
<link rel="stylesheet" href="{{ asset('css/nominas-index.css') }}">
<link rel="stylesheet" href="{{ asset('css/nominas-index-compact.css') }}">

<div class="page-heading payroll-index-heading">
    <div>
        <span class="eyebrow">Administración y nóminas</span>
        <h2>Nóminas</h2>
        <p>Revisa el período, los empleados incluidos y el estado de cada pago.</p>
    </div>
    <a class="button button--primary payroll-new-button" href="{{ route('nominas.create') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Nueva nómina
    </a>
</div>

<section class="payroll-stats payroll-index-stats" aria-label="Resumen de nóminas">
    <article><span class="payroll-stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10v4H7zM5 7h14v14H5zM8 11h8M8 15h5"/></svg></span><div><small>Pendientes</small><strong>{{ $indicators['pendientes'] }}</strong><em>Por revisar o pagar</em></div></article>
    <article><span class="payroll-stat-icon payroll-stat-icon--success"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg></span><div><small>Pagadas</small><strong>{{ $indicators['pagadas'] }}</strong><em>Pagos confirmados</em></div></article>
    <article><span class="payroll-stat-icon payroll-stat-icon--muted"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></span><div><small>Anuladas</small><strong>{{ $indicators['anuladas'] }}</strong><em>Fuera de operación</em></div></article>
    <article class="payroll-stat-total"><span class="payroll-stat-icon payroll-stat-icon--total"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 6h14v12H5zM8 10h8M8 14h5"/></svg></span><div><small>Total válido visible</small><strong>L {{ number_format($indicators['total'],2) }}</strong><em>{{ $nominas->total() }} registros encontrados</em></div></article>
</section>

<section class="dashboard-panel payroll-list-panel payroll-index-panel">
    <div class="payroll-list-intro">
        <div><span class="eyebrow">Control de pagos</span><h3>Historial de nóminas</h3><p>Consulta rápidamente quién está incluido en cada período.</p></div>
        <span class="payroll-record-count">{{ $nominas->total() }} registros</span>
    </div>
    <form class="filter-bar payroll-filter" method="GET">
        <label class="payroll-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/></svg><input name="q" value="{{ request('q') }}" placeholder="Buscar por número de nómina" aria-label="Buscar por número de nómina"></label>
        <select name="estado" aria-label="Filtrar por estado"><option value="">Todos los estados</option><option value="pendiente" @selected(request('estado')==='pendiente')>Pendientes</option><option value="pagada" @selected(request('estado')==='pagada')>Pagadas</option><option value="anulada" @selected(request('estado')==='anulada')>Anuladas</option></select>
        <button class="button button--ghost" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>Filtrar</button>
    </form>
    <div class="payroll-table-wrap">
        <table class="data-table payroll-table payroll-index-table">
            <thead><tr><th>Nómina</th><th>Empleado(s)</th><th>Período</th><th>Frecuencia</th><th>Total neto</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
            @forelse($nominas as $n)
                @php($employeeNames = $n->detalles->map(fn ($detalle) => $detalle->empleado?->nombre)->filter()->values())
                <tr>
                    <td><strong class="payroll-number">{{ $n->numero_nomina }}</strong><small>Creada {{ $n->created_at?->format('d/m/Y') }}</small></td>
                    <td class="payroll-employee-column" title="{{ $employeeNames->join(', ') }}">
                        @if($employeeNames->isNotEmpty())
                            <div class="payroll-employee-list">@foreach($employeeNames->take(2) as $employeeName)<span class="payroll-employee-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 20c.8-3.2 3.1-5 7-5s6.2 1.8 7 5"/></svg>{{ $employeeName }}</span>@endforeach @if($employeeNames->count()>2)<small>+ {{ $employeeNames->count()-2 }} más</small>@endif</div>
                        @else <span class="payroll-no-employees">Sin empleados asociados</span> @endif
                    </td>
                    <td>{{ $n->periodo_inicio->format('d/m/Y') }} <span class="payroll-arrow">→</span> {{ $n->periodo_fin->format('d/m/Y') }}</td>
                    <td><span class="payroll-frequency">Período administrativo</span></td>
                    <td class="money">L {{ number_format($n->total_pagar,2) }}</td>
                    <td><span class="payroll-status payroll-status--{{ $n->estado }}">{{ ucfirst($n->estado) }}</span></td>
                    <td class="payroll-actions">@if($n->estado==='pendiente' && $actions['edit'])<a class="button button--ghost button--small" href="{{ route('nominas.show',$n->id) }}#ajustes">Gestionar</a>@elseif($n->estado==='pagada')<a class="button button--ghost button--small" href="{{ route('nominas.show',$n->id) }}">Ver detalle</a><a class="button button--pdf button--small" href="{{ route('nominas.pdf',$n->id) }}"><svg class="payroll-action-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6zM15 3v5h4M8 15h8M8 18h5"/></svg>PDF</a><a class="button button--ghost button--small" href="{{ route('nominas.print',$n->id) }}" data-payroll-print><svg class="payroll-action-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V4h12v5M6 18H4v-7h16v7h-2M7 15h10v5H7z"/></svg>Imprimir</a>@elseif($n->estado==='anulada')<a class="button button--ghost button--small" href="{{ route('nominas.show',$n->id) }}">Ver detalle</a>@endif @if($n->estado==='pendiente' && $actions['cancel'])<a class="button button--danger button--small" href="{{ route('nominas.show',$n->id) }}#anular">Anular</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="payroll-empty"><span class="payroll-empty-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10v4H7zM5 7h14v14H5zM8 11h8M8 15h5"/></svg></span><strong>No hay nóminas para este filtro</strong><small>Prueba con otro estado o genera una nueva nómina.</small></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $nominas->links() }}
</section>
</x-app-layout>
