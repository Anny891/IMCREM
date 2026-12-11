@props(['items' => []])

<nav class="breadcrumbs" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Inicio</a>
    @foreach ($items as $item)
        <span aria-hidden="true">/</span>
        @if (is_array($item))
            @if (! empty($item['url']))
                <a href="{{ $item['url'] }}">{{ $item['label'] ?? '' }}</a>
            @else
                <span @if ($loop->last) aria-current="page" @endif>{{ $item['label'] ?? '' }}</span>
            @endif
        @else
            <span @if ($loop->last) aria-current="page" @endif>{{ $item }}</span>
        @endif
    @endforeach
</nav>
