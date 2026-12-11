<div class="form-grid">
    <x-form.field label="Nombre completo" name="name" :value="$usuario->name ?? ''" required placeholder="Ej. Ana López" />
    <x-form.field label="Nombre de usuario" name="username" :value="$usuario->username ?? ''" required placeholder="ana.lopez" pattern="[A-Za-z0-9._-]+" />
    <x-form.field label="Correo electrónico" name="email" type="email" :value="$usuario->email ?? ''" required placeholder="ana@empresa.com" />
    @if (! isset($usuario))
        <x-form.search-select name="empresa_id" label="Empresa" :options="$empresas->map(fn ($empresa) => ['value' => $empresa->id, 'label' => $empresa->nombre])->all()" :value="old('empresa_id', $empresaPreseleccionada ?? '')" required placeholder="Selecciona una empresa" hint="Solo se muestran empresas activas." />
    @endif
</div>
