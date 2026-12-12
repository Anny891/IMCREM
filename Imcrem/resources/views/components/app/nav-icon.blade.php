@props(['name'])

@php
    $paths = [
        'building' => 'M4 20h16M6 20V5l6-2 6 2v15M9 8h1m4 0h1M9 12h1m4 0h1',
        'users' => 'M16 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M9.5 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm5.5-7a4 4 0 0 1 0 7.7M17 14a4 4 0 0 1 4 4v2',
        'grid' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'history' => 'M4 12a8 8 0 1 0 2-5.3M4 5v5h5M12 7v5l3 2',
        'settings' => 'M12 3v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1m0-12.8-2.1 2.1m-8.6 8.6-2.1 2.1M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z',
        'products' => 'M4 7h16v13H4zM7 7V4h10v3M8 12h8M8 16h5',
        'categories' => 'M4 5h16v14H4zM8 9h8M8 13h5',
        'movements' => 'M5 5h14v14H5zM8 9h2m2 0h4M8 13h2m2 0h4M8 17h2',
        'adjustments' => 'M12 3v18M3 12h18M7 7l10 10M17 7 7 17',
        'sales' => 'M4 5h16v14H4zM8 9h8M8 13h5',
        'inventory' => 'M3 7h18M5 7v13h14V7M8 7V4h8v3M9 11h6',
        'cash' => 'M3 6h18v12H3zM7 12h.01M17 12h.01M12 9v6',
        'analysis' => 'M4 19V5m0 14h16M8 16v-4m4 4V8m4 8v-7',
        'profits' => 'M5 18V9m5 9V5m5 13v-6m5 6H3M5 7l5-3 5 2 5-4',
        'reports' => 'M6 3h9l4 4v14H6zM15 3v5h4M9 12h6m-6 4h6',
    ];
@endphp

<svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $paths[$name] ?? 'M5 12h14M12 5v14' }}"/></svg>
