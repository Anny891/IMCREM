<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'IMCREM | Plataforma' }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('css/imcrem.css') }}">
        <script src="{{ asset('js/imcrem.js') }}" defer></script>
    @endif
    <script src="{{ asset('js/empresa-form.js') }}" defer></script>
    <script src="{{ asset('js/empleado-form.js') }}" defer></script>
    <script src="{{ asset('js/inventario-form.js') }}" defer></script>
    <script src="{{ asset('js/compra-form.js') }}" defer></script>
    <script src="{{ asset('js/ventas-form.js') }}" defer></script>
    <script src="{{ asset('js/client-selector.js') }}" defer></script>
    <script src="{{ asset('js/numeric-fields.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/inventory-nav.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sales-history.css') }}">
    <link rel="stylesheet" href="{{ asset('css/caja.css') }}">
    <link rel="stylesheet" href="{{ asset('css/caja-premium.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/caja-history.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/business-config.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cotizaciones.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar-premium.css') }}?v=tech2">
    <link rel="stylesheet" href="{{ asset('css/app-shell.css') }}">
    <link rel="stylesheet" href="{{ asset('css/breadcrumbs-premium.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inteligencia.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inteligencia-charts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inteligencia-simulator.css') }}">
    <link rel="stylesheet" href="{{ asset('css/reports-premium.css') }}">
    <link rel="stylesheet" href="{{ asset('css/employee-permissions.css') }}">
    <link rel="stylesheet" href="{{ asset('css/simulator-simple.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sim-modern.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sim-premium.css') }}">
    <link rel="stylesheet" href="{{ asset('css/simulator-search.css') }}">
    <link rel="stylesheet" href="{{ asset('css/confirm-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/nomina-actions.css') }}">
    <script src="{{ asset('js/caja.js') }}" defer></script>
    <script src="{{ asset('js/sidebar-premium.js') }}" defer></script>
</head>
<body class="app-body">
    <div class="app-frame">
        @php($empresaContext = request()->attributes->get('current_company'))
        <x-app.sidebar :usuario="$usuario" :empresa="$empresaContext" />
        <div class="app-content" data-app-content>
            <x-app.navbar :usuario="$usuario" :empresa="$empresaContext" :title="$title ?? 'Panel principal'" />
            <main class="app-main" id="main-content" tabindex="-1">
                <x-app.breadcrumbs :items="$breadcrumbs ?? []" />
                @if (session('status'))
                    <div class="alert alert--success" role="status">{{ session('status') }}</div>
                @endif
                {{ $slot }}
            </main>
            <x-app.footer />
        </div>
    </div>
    <div class="sidebar-scrim" data-sidebar-scrim hidden></div>
    <x-app.confirm-modal />
    <script src="{{ asset('js/confirm-modal.js') }}" defer></script>
    <script src="{{ asset('js/nomina-print.js') }}" defer></script>
</body>
</html>
