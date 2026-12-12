<x-app-layout title="Detalle de nómina" :breadcrumbs="[['label'=>'Nóminas','url'=>route('nominas.index')],$nomina->numero_nomina]"><link rel="stylesheet" href="{{ asset('css/nominas.css') }}">
<div class="page-heading"><div><span class="eyebrow">Nómina {{ ucfirst($nomina->estado) }}</span><h2>{{ $nomina->numero_nomina }}</h2><p>{{ $nomina->periodo_inicio->format('d/m/Y') }} – {{ $nomina->periodo_fin->format('d/m/Y') }}</p></div><a class="button button--ghost" href="{{ route('nominas.print',$nomina->id) }}" target="_blank">Imprimir</a></div>
@if($errors->any())
<div class="alert alert--error">{{ $errors->first() }}</div>
@endif
@if(session('status'))
<div class="alert alert--success">{{ session('status') }}</div>
@endif
<section class="dashboard-panel payroll-panel">
<form method="POST" action="{{ route('nominas.update',$nomina->id) }}" data-payroll-form>
@csrf @method('PUT')
<div class="table-wrap"><table class="data-table"><thead><tr><th>Empleado</th><th>Cargo</th><th>Salario período</th><th>Bonificaciones</th><th>Deducciones</th><th>Neto</th><th>Observaciones</th></tr></thead><tbody>
@foreach($nomina->detalles as $d)
<tr data-salary="{{ $d->salario_periodo }}"><td>{{ $d->empleado->nombre }}</td><td>{{ $d->empleado->cargo }}</td><td>L {{ number_format($d->salario_periodo,2) }}</td><td><input data-bonus name="detalles[{{ $d->id }}][bonificaciones]" type="number" min="0" step="0.01" value="{{ $d->bonificaciones }}"></td><td><input data-deduction name="detalles[{{ $d->id }}][deducciones]" type="number" min="0" step="0.01" value="{{ $d->deducciones }}"><small data-row-error hidden></small></td><td data-net>L {{ number_format($d->total_neto,2) }}</td><td><input name="detalles[{{ $d->id }}][observaciones]" value="{{ $d->observaciones }}"></td></tr>
@endforeach
</tbody></table></div>
<p data-payroll-error class="alert alert--error" hidden></p>
<div class="payroll-totals"><span>Salarios: <b data-total-salary>L {{ number_format($nomina->total_salarios,2) }}</b></span><span>Bonificaciones: <b data-total-bonus>L {{ number_format($nomina->total_bonificaciones,2) }}</b></span><span>Deducciones: <b data-total-deduction>L {{ number_format($nomina->total_deducciones,2) }}</b></span><strong>Total neto: <b data-total-net>L {{ number_format($nomina->total_pagar,2) }}</b></strong></div>
@if($nomina->estado === 'pendiente')
<button data-save class="button button--ghost">Guardar ajustes</button>
@endif
</form>
@if($nomina->estado === 'pendiente')
<form method="POST" action="{{ route('nominas.pay',$nomina->id) }}">
@csrf
<input type="hidden" name="fecha_pago" value="{{ now('America/Tegucigalpa')->format('Y-m-d') }}"><input type="hidden" name="metodo_pago" value="transferencia"><button class="button button--primary" onclick="return confirm('¿Confirmar pago?')">Confirmar pago</button>
</form>
@endif
</section>
<script src="{{ asset('js/nominas-form.js') }}" defer></script>
</x-app-layout>
