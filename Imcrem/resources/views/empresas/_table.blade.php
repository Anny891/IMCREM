@if ($empresas->isEmpty())
    <x-app.empty-state title="No hay empresas que mostrar" message="Prueba con otros filtros o registra la primera empresa." />
@else
<div class="table-wrap"><table class="data-table"><thead><tr><th>Empresa</th><th>Rubro</th><th>Ubicación</th><th>Contacto</th><th>Estado</th><th>Registro</th><th></th></tr></thead><tbody>
@foreach ($empresas as $empresa)<tr><td><a class="table-link" href="{{ route('empresas.show', $empresa) }}"><span class="avatar avatar--company">{{ strtoupper(substr($empresa->nombre, 0, 1)) }}</span><span><strong>{{ $empresa->nombre }}</strong><small>{{ $empresa->razon_social ?: 'Sin razón social' }}</small></span></a></td><td>{{ $empresa->rubro }}</td><td>{{ $empresa->departamento }}<small>{{ $empresa->municipio }}</small></td><td>{{ $empresa->telefono }}</td><td><x-app.status-badge :active="$empresa->estado" /></td><td>{{ $empresa->created_at?->format('d/m/Y') }}</td><td><a class="button button--small button--ghost" href="{{ route('empresas.show', $empresa) }}">Ver</a></td></tr>@endforeach
</tbody></table></div><div class="pagination-row">{{ $empresas->onEachSide(1)->links() }}</div>
@endif
