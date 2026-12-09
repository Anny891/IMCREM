@props(['items' => []])

<nav class="breadcrumbs" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Inicio</a>
    @foreach ($items as $item)
        <span aria-hidden="true">/</span>
        <span @if ($loop->last) aria-current="page" @endif>{{ $item }}</span>
    @endforeach
</nav>
