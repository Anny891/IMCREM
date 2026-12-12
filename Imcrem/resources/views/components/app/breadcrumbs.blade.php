@props(['items' => []])

@php
    $iconFor = static function (string $label): string {
        $value = mb_strtolower($label);

        return match (true) {
            str_contains($value, 'inicio') => 'home',
            str_contains($value, 'panel') => 'building',
            str_contains($value, 'venta') => 'sales',
            str_contains($value, 'cotiz') => 'quotes',
            str_contains($value, 'inventario') || str_contains($value, 'producto') => 'inventory',
            str_contains($value, 'categor') => 'categories',
            str_contains($value, 'movimiento') => 'movements',
            str_contains($value, 'compra') || str_contains($value, 'proveedor') => 'purchases',
            str_contains($value, 'cliente') => 'customers',
            str_contains($value, 'empleado') || str_contains($value, 'usuario') => 'users',
            str_contains($value, 'nómina') || str_contains($value, 'nomina') => 'payroll',
            str_contains($value, 'caja') => 'cash',
            str_contains($value, 'gasto') => 'expenses',
            str_contains($value, 'ganancia') => 'profits',
            str_contains($value, 'análisis') || str_contains($value, 'analisis') => 'analysis',
            str_contains($value, 'simulador') => 'analysis',
            str_contains($value, 'reporte') => 'reports',
            str_contains($value, 'configur') => 'settings',
            str_contains($value, 'bitácora') || str_contains($value, 'bitacora') => 'history',
            str_contains($value, 'módulo') || str_contains($value, 'modulo') => 'grid',
            str_contains($value, 'empresa') || str_contains($value, 'superadmin') => 'building',
            default => 'grid',
        };
    };
@endphp

<nav class="breadcrumbs" aria-label="Ruta de navegación">
    <a class="breadcrumbs__home" href="{{ route('dashboard') }}" aria-label="Ir al inicio">
        <x-app.nav-icon name="home" />
        <span>Inicio</span>
    </a>
    @php
        $lastIcon = 'grid';
    @endphp
    @foreach ($items as $item)
        @php
            $label = is_array($item) ? ($item['label'] ?? '') : $item;
            $url = is_array($item) ? ($item['url'] ?? null) : null;
            $icon = is_array($item) ? ($item['icon'] ?? $iconFor((string) $label)) : $iconFor((string) $label);
            $generic = mb_strtolower((string) $label);
            $hasIcon = is_array($item) && ! empty($item['icon']);
            if ($loop->index > 0 && ! $hasIcon) {
                if (str_contains($generic, 'editar') || str_contains($generic, 'nuevo') || str_contains($generic, 'detalle') || str_contains($generic, 'papelera') || str_contains($generic, 'registrar')) {
                    $icon = $lastIcon;
                }
            }
            $isCurrent = $loop->last;
        @endphp
        <x-app.nav-icon name="chevron" class="breadcrumbs__separator" />
        @if ($isCurrent)
            <span class="breadcrumbs__current" aria-current="page">
                <x-app.nav-icon :name="$icon" />
                <span>{{ $label }}</span>
            </span>
        @elseif ($url)
            <a class="breadcrumbs__link" href="{{ $url }}">
                <x-app.nav-icon :name="$icon" />
                <span>{{ $label }}</span>
            </a>
        @else
            <span class="breadcrumbs__context">
                <x-app.nav-icon :name="$icon" />
                <span>{{ $label }}</span>
            </span>
        @endif
        @php
            $lastIcon = $icon;
        @endphp
    @endforeach
</nav>
