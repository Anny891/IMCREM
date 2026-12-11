@php($selectedDepartamento = old('departamento', $empresa->departamento ?? ''))
@php($selectedMunicipio = old('municipio', $empresa->municipio ?? ''))
@php($savedRubro = old('rubro', $empresa->rubro ?? ''))
@php($isCustomRubro = $savedRubro !== '' && ! in_array($savedRubro, $rubros, true))
@php($showCustomRubro = $isCustomRubro || $savedRubro === 'Otro')
@php($departmentOptions = collect($catalogo)->map(fn ($item, $key) => ['value' => $item['label'], 'label' => $item['label'], 'key' => $key])->values()->all())
@php($municipalityOptions = collect($catalogo)->flatMap(fn ($item, $key) => collect($item['municipios'])->map(fn ($municipio) => ['value' => $municipio, 'label' => $municipio, 'group' => $key]))->values()->all())
<x-form.field label="Nombre comercial" name="nombre" :value="$empresa->nombre ?? ''" required placeholder="Ej. Dulcería La Estrella" />
<x-form.field label="Razón social" name="razon_social" :value="$empresa->razon_social ?? ''" placeholder="Ej. La Estrella S. de R.L." />
<label class="form-field" for="rtn"><span>RTN <small>(opcional)</small></span><input id="rtn" name="rtn" value="{{ old('rtn', $empresa->rtn ?? '') }}" inputmode="numeric" maxlength="14" pattern="\d{14}" placeholder="00000000000000" data-rtn><small class="field-hint"><span data-rtn-count>0</span>/14 dígitos</small>@error('rtn')<small class="field-error">{{ $message }}</small>@enderror</label>
<x-form.search-select name="rubro" label="Rubro" :options="array_map(fn ($rubro) => ['value' => $rubro, 'label' => $rubro], $rubros)" :value="$isCustomRubro ? 'Otro' : $savedRubro" required data-rubro-select />
<div class="custom-rubro-wrap" data-custom-rubro @if (! $showCustomRubro) hidden @endif><x-form.field label="Especifica el rubro" name="rubro_otro" :value="$isCustomRubro ? $savedRubro : old('rubro_otro', '')" :required="$showCustomRubro" placeholder="Ej. Reparación de celulares" /></div>
<x-form.search-select name="departamento" label="Departamento" :options="$departmentOptions" :value="$selectedDepartamento" required />
<x-form.search-select name="municipio" label="Municipio" :options="$municipalityOptions" :value="$selectedMunicipio" required :disabled="! $selectedDepartamento" dependent="departamento" />
<label class="form-field form-field--wide" for="direccion"><span>Dirección <small>(opcional)</small></span><textarea id="direccion" name="direccion" maxlength="255" placeholder="Barrio, colonia, calle y referencias">{{ old('direccion', $empresa->direccion ?? '') }}</textarea>@error('direccion')<small class="field-error">{{ $message }}</small>@enderror</label>
<x-form.phone label="Teléfono" name="telefono" :value="$empresa->telefono ?? ''" required />
<div><x-form.phone label="WhatsApp" name="whatsapp" :value="$empresa->whatsapp ?? ''" /><label class="check-inline"><input type="checkbox" data-same-phone> Usar el teléfono como WhatsApp</label></div>
<x-form.field label="Correo empresarial" name="email" type="email" :value="$empresa->email ?? ''" placeholder="contacto@empresa.com" />
<p class="form-legend"><b>*</b> Campos obligatorios. Los demás son opcionales.</p>
