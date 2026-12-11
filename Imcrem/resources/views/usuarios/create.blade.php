<x-app-layout title="Nuevo administrador" :breadcrumbs="[['label' => 'Usuarios', 'url' => route('usuarios.index')], 'Nuevo administrador']">
    <div class="page-heading"><div><span class="eyebrow">Cuenta empresarial</span><h2>Nuevo administrador</h2><p>Registra una cuenta para una empresa activa.</p></div><a class="button button--ghost" href="{{ route('usuarios.index') }}">← Volver</a></div>
    @if ($errors->any())<div class="alert alert--error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('usuarios.store') }}" class="dashboard-panel form-panel" data-user-form>
        @csrf
        @include('usuarios._form')
        <div class="form-grid password-grid"><label class="form-field"><span>Contraseña <b class="required-mark">*</b></span><span class="password-field"><input id="admin-password" type="password" name="password" required minlength="12" data-admin-password><button type="button" data-password-toggle="admin-password">Mostrar</button></span><small class="field-hint">Mínimo 12 caracteres, mayúscula, número y símbolo.</small></label><label class="form-field"><span>Confirmar contraseña <b class="required-mark">*</b></span><input type="password" name="password_confirmation" required minlength="12"></label></div>
        <div class="wizard-actions"><a class="button button--ghost" href="{{ route('usuarios.index') }}">Cancelar</a><button class="button button--primary">Crear administrador</button></div>
    </form>
</x-app-layout>
