<link rel="stylesheet" href="{{ asset('css/employee-form.css') }}?v=1">
@php
    $editing = isset($empleado);
    $cargoOptions = ['Vendedor/Cajero', 'Encargado de inventario', 'Encargado de compras', 'Contador'];
    $savedCargo = old('cargo', $empleado->cargo ?? '');
    $cargoIsCustom = $savedCargo !== '' && ! in_array($savedCargo, $cargoOptions, true);
    $cargoValue = $cargoIsCustom ? 'Otro' : $savedCargo;
    $customCargo = old('cargo_otro', $cargoIsCustom ? $savedCargo : '');
@endphp
<section class="form-section"><div class="panel-heading"><div><span class="eyebrow">Sección 1</span><h3>Información personal</h3></div></div><div class="form-grid">
    <x-form.field label="DNI" name="dni" :value="$empleado->dni ?? ''" required maxlength="13" minlength="13" inputmode="numeric" placeholder="13 dígitos" />
    <x-form.field label="Nombre completo" name="nombre" :value="$empleado->nombre ?? ''" required maxlength="150" placeholder="Ej. Ana López" />
    <x-form.field label="Teléfono" name="telefono" :value="$empleado->telefono ?? ''" required maxlength="8" inputmode="numeric" placeholder="99999999" />
    <x-form.field label="Correo electrónico" name="email" type="email" :value="$empleado->email ?? ''" placeholder="ana@empresa.com" />
    <x-form.field label="Dirección" name="direccion" :value="$empleado->direccion ?? ''" maxlength="255" />
</div></section>
<section class="form-section"><div class="panel-heading"><div><span class="eyebrow">Sección 2</span><h3>Información laboral</h3></div></div><div class="form-grid">
    <label class="form-field"><span>Cargo <b class="required-mark">*</b></span><select name="cargo" required data-cargo-select><option value="">Seleccione un cargo</option>@foreach ($cargoOptions as $cargo)<option value="{{ $cargo }}" @selected($cargoValue === $cargo)>{{ $cargo }}</option>@endforeach<option value="Otro" @selected($cargoValue === 'Otro')>Otro</option></select>@error('cargo')<small class="field-error">{{ $message }}</small>@enderror</label>
    <div class="form-field" data-custom-cargo hidden><label for="cargo_otro">Especifica el cargo <b class="required-mark">*</b></label><input id="cargo_otro" name="cargo_otro" value="{{ $customCargo }}" maxlength="100" placeholder="Escribe el cargo" data-custom-cargo-input disabled>@error('cargo_otro')<small class="field-error">{{ $message }}</small>@enderror</div>
    <x-form.field label="Fecha de contratación" name="fecha_contratacion" type="date" :value="isset($empleado) ? $empleado->fecha_contratacion?->format('Y-m-d') : ''" required />
    <x-form.field label="Salario base mensual" name="salario_base" type="number" :value="$empleado->salario_base ?? ''" required min="0.01" step="0.01" />
    <label class="form-field"><span>Frecuencia de pago <b class="required-mark">*</b></span><select name="frecuencia_pago" required><option value="">Selecciona una opción</option>@foreach (['semanal' => 'Semanal', 'quincenal' => 'Quincenal', 'mensual' => 'Mensual'] as $value => $label)<option value="{{ $value }}" @selected(old('frecuencia_pago', $empleado->frecuencia_pago ?? '') === $value)>{{ $label }}</option>@endforeach</select>@error('frecuencia_pago')<small class="field-error">{{ $message }}</small>@enderror</label>
</div><small class="form-note">El salario base se registra como referencia mensual, aunque la frecuencia de pago sea semanal o quincenal.</small></section>
@if (! $editing)
<section class="form-section"><div class="panel-heading"><div><span class="eyebrow">Sección 3</span><h3>Acceso al sistema</h3></div></div><label class="check-inline"><input type="checkbox" name="crear_cuenta" value="1" data-create-account @checked(old('crear_cuenta'))> Crear cuenta de acceso para este empleado</label><div data-account-fields hidden><div class="form-grid"><x-form.field label="Nombre de usuario" name="username" maxlength="50" pattern="[A-Za-z0-9._-]+" data-account-required /><p class="form-note">Se reutilizará el correo electrónico registrado arriba.</p></div><div class="form-grid"><x-form.field label="Contraseña" name="password" type="password" minlength="12" autocomplete="new-password" data-account-required /><x-form.field label="Confirmación de contraseña" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" data-account-required /></div><small class="form-note">La cuenta siempre tendrá rol empleado y quedará vinculada a esta empresa.</small></div></section>
@endif
