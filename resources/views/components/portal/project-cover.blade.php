{{-- Portada del proyecto; si no tiene, la genérica. Las medidas las pone quien la usa. --}}
@props(['project'])
<img src="{{ $project->cover_path ? route('projects.cover', $project) : asset('images/innovartec/portal/proyecto-portada.webp') }}" alt=""
    {{ $attributes->class('shrink-0 object-cover') }}>
