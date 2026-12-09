@props(['title' => 'Panel principal', 'breadcrumbs' => [], 'usuario' => auth()->user()])

@include('layouts.app', compact('slot', 'title', 'breadcrumbs', 'usuario'))
