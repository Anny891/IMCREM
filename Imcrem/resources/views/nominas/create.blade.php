<x-app-layout title="Nueva nómina" :breadcrumbs="[['label' => 'Nóminas', 'url' => route('nominas.index')], 'Nueva']">
    <link rel="stylesheet" href="{{ asset('css/nominas.css') }}">

    <div class="page-heading">
        <div><h2>Generar nómina</h2><p>Selecciona la frecuencia y el período de trabajo correspondiente.</p></div>
    </div>

    @if($errors->any())<div class="alert alert--error">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('nominas.store') }}" class="dashboard-panel payroll-create" data-payroll-create>
        @csrf
        <div class="payroll-help"><div class="payroll-help-title"><span aria-hidden="true">▪</span><strong>Reglas de cálculo</strong></div><div class="payroll-rules"><span><b>Semanal</b><small>Mensual × 12 ÷ 52</small></span><span><b>Quincenal</b><small>Mensual ÷ 2</small></span><span><b>Mensual</b><small>Salario completo</small></span></div><small class="payroll-help-note">Regla administrativa interna; no sustituye un cálculo laboral legal.</small></div>

        <div class="form-grid">
            <label class="form-field"><span>Frecuencia de pago <b class="required-mark">*</b></span><select name="frecuencia_pago" data-frequency required><option value="semanal">Semanal</option><option value="quincenal">Quincenal</option><option value="mensual">Mensual</option></select></label>
            <label class="form-field"><span>Inicio del período <b class="required-mark">*</b></span><input type="date" name="periodo_inicio" data-start required></label>
            <label class="form-field"><span>Fin del período <b class="required-mark">*</b></span><input type="date" name="periodo_fin" data-end required></label>
        </div>

        <div class="payroll-employee-heading"><div><h3>Empleados elegibles</h3><p data-employee-message>Selecciona los empleados que incluirás en esta nómina.</p></div><label class="check-inline"><input type="checkbox" data-select-all> Seleccionar todos</label></div>
        <div class="payroll-employees">
            @forelse($empleados as $e)
                <label class="payroll-employee" data-employee data-frequency-value="{{ $e->frecuencia_pago }}" data-salary="{{ $e->salario_base }}" data-hire-date="{{ $e->fecha_contratacion->format('Y-m-d') }}" data-payroll-periods='@json($periods[$e->id] ?? [])'><input type="checkbox" name="empleados[]" value="{{ $e->id }}" data-employee-check><span><strong>{{ $e->nombre }}</strong><small>{{ $e->cargo }} · {{ ucfirst($e->frecuencia_pago) }}</small><em data-employee-status></em></span><b data-employee-pay>L 0.00</b></label>
            @empty
                <p class="empty-state">No hay empleados activos disponibles.</p>
            @endforelse
        </div>

        <div class="payroll-preview"><span><small>Empleados seleccionados</small><strong data-selected-count>0</strong></span><span><small>Período</small><strong data-period-label>—</strong></span><span><small>Total estimado</small><strong data-estimated-total>L 0.00</strong></span></div>
        <p class="alert alert--error" data-payroll-create-error hidden></p>
        <div class="payroll-create-actions"><span>La fecha de pago se solicitará al confirmar la nómina pendiente.</span><button class="button button--primary" data-generate disabled>Generar nómina</button></div>
    </form>

    <style>
        .payroll-employee-status{display:block;font-size:.7rem;font-style:normal;font-weight:600}.payroll-employee-status[data-state="pagada"]{color:#11834f}.payroll-employee-status[data-state="pendiente"]{color:#9a6500}.payroll-employee-status[data-state="missing"]{color:#2b67d9}.payroll-employee-status[data-state="hidden"]{display:none}.payroll-employee:has(input:disabled){opacity:.72;background:#f8fafc}.payroll-employee:has(input:disabled) input{cursor:not-allowed}
    </style>
    <script src="{{ asset('js/nominas-create.js') }}" defer></script>
</x-app-layout>
