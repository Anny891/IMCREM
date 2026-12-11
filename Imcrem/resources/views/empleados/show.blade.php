<x-app-layout title="Detalle de empleado" :breadcrumbs="[['label' => 'Empleados', 'url' => route('empleados.index')], $empleado->nombre]">
    <div class="page-heading"><div><span class="eyebrow">Ficha del empleado</span><h2>{{ $empleado->nombre }}</h2><p>{{ $empleado->cargo }} · {{ $empleado->empresa->nombre }}</p></div><div class="heading-actions"><a class="button button--ghost" href="{{ route('empleados.edit', $empleado->id) }}">Editar</a><form method="POST" action="{{ route('empleados.state', $empleado->id) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="{{ $empleado->estado ? 0 : 1 }}"><button class="button {{ $empleado->estado ? 'button--danger' : 'button--primary' }}">{{ $empleado->estado ? 'Desactivar' : 'Activar' }}</button></form></div></div>
    @if ($errors->any())
        <div class="alert alert--error">{{ $errors->first() }}</div>
    @endif
    <div class="detail-grid"><section class="dashboard-panel"><div class="panel-heading"><h3>Información general</h3><x-app.status-badge :active="$empleado->estado" /></div><dl class="detail-list"><div><dt>DNI</dt><dd>{{ $empleado->dni }}</dd></div><div><dt>Teléfono</dt><dd>{{ $empleado->telefono }}</dd></div><div><dt>Correo</dt><dd>{{ $empleado->email ?: 'No registrado' }}</dd></div><div><dt>Dirección</dt><dd>{{ $empleado->direccion ?: 'No registrada' }}</dd></div></dl></section><section class="dashboard-panel"><div class="panel-heading"><h3>Información laboral</h3></div><dl class="detail-list"><div><dt>Cargo</dt><dd>{{ $empleado->cargo }}</dd></div><div><dt>Contratación</dt><dd>{{ $empleado->fecha_contratacion?->format('d/m/Y') }}</dd></div><div><dt>Salario base mensual</dt><dd>L {{ number_format((float) $empleado->salario_base, 2) }}</dd></div><div><dt>Frecuencia</dt><dd>{{ ucfirst($empleado->frecuencia_pago) }}</dd></div></dl></section></div>
    <section class="dashboard-panel"><div class="panel-heading"><div><span class="eyebrow">Cuenta de acceso</span><h3>{{ $empleado->usuario ? 'Cuenta vinculada' : 'Sin cuenta' }}</h3></div></div>
        @if ($empleado->usuario)
            <div class="user-context"><span class="avatar">{{ strtoupper(substr($empleado->usuario->name, 0, 1)) }}</span><div><strong>{{ $empleado->usuario->username }}</strong><small>{{ $empleado->usuario->email }} · {{ $empleado->usuario->estado ? 'Activa' : 'Inactiva' }}</small></div></div>
            <div class="heading-actions"><form method="POST" action="{{ route('empleados.account.state', $empleado->id) }}">@csrf @method('PATCH')<input type="hidden" name="estado" value="{{ $empleado->usuario->estado ? 0 : 1 }}"><button class="button button--small {{ $empleado->usuario->estado ? 'button--danger' : 'button--primary' }}">{{ $empleado->usuario->estado ? 'Desactivar acceso' : 'Activar acceso' }}</button></form></div>
            <form method="POST" action="{{ route('empleados.account.password', $empleado->id) }}" class="form-grid">@csrf<x-form.field label="Nueva contraseña" name="password" type="password" required minlength="12" /><x-form.field label="Confirmación" name="password_confirmation" type="password" required minlength="12" /><div><button class="button button--ghost">Restablecer contraseña</button></div></form>
        @else
            <form method="POST" action="{{ route('empleados.account', $empleado->id) }}" class="form-grid">@csrf<x-form.field label="Nombre de usuario" name="username" required pattern="[A-Za-z0-9._-]+" /><x-form.field label="Correo de acceso" name="email" type="email" :value="$empleado->email ?? ''" required /><x-form.field label="Contraseña" name="password" type="password" required minlength="12" /><x-form.field label="Confirmación" name="password_confirmation" type="password" required minlength="12" /><div><button class="button button--primary">Crear cuenta de empleado</button></div></form>
        @endif
    </section>
    <section class="dashboard-panel"><div class="panel-heading"><div><span class="eyebrow">Permisos personalizados</span><h3>Acceso efectivo</h3></div></div>
        @if ($empleado->usuario)
            <form method="POST" action="{{ route('empleados.permissions', $empleado->id) }}">@csrf @method('PUT')
                @forelse ($permisos as $modulo => $items)
                    <div class="permission-group"><h4>{{ $modulo }}</h4>
                        @foreach ($items as $permission)
                            <label class="permission-row"><span><strong>{{ $permission['nombre'] }}</strong><small>{{ $permission['descripcion'] }}</small></span><select name="decisiones[{{ $permission['id'] }}]"><option value="default" @selected(! $permission['personalizado'])>Predeterminado ({{ $permission['predeterminado'] ? 'permitido' : 'denegado' }})</option><option value="permitir" @selected($permission['personalizado'] && $permission['permitido'])>Permitir</option><option value="denegar" @selected($permission['personalizado'] && ! $permission['permitido'])>Denegar</option></select></label>
                        @endforeach
                    </div>
                @empty
                    <x-app.empty-state title="Sin permisos configurables" message="No hay módulos empresariales habilitados para este perfil." />
                @endforelse
                @if ($permisos)<button class="button button--primary">Guardar permisos</button>@endif
            </form>
        @else
            <x-app.empty-state title="Crea una cuenta primero" message="Los permisos se personalizan sobre una cuenta de empleado activa." />
        @endif
    </section>
</x-app-layout>
