@props(['name'])

@php
    $paths = [
        'building' => 'M4 20h16M6 20V5l6-2 6 2v15M9 8h1m4 0h1M9 12h1m4 0h1',
        'users' => 'M16 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M9.5 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm5.5-7a4 4 0 0 1 0 7.7M17 14a4 4 0 0 1 4 4v2',
        'grid' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'history' => 'M4 12a8 8 0 1 0 2-5.3M4 5v5h5M12 7v5l3 2',
        'settings' => 'M12 3v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1m0-12.8-2.1 2.1m-8.6 8.6-2.1 2.1M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z',
    ];
@endphp

<svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $paths[$name] ?? 'M5 12h14M12 5v14' }}"/></svg>
