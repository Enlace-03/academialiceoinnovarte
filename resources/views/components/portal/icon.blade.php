{{-- Ícono monocromo de Figma pintado con el color del texto (máscara CSS). --}}
@props(['name'])
@php $url = asset("images/innovartec/portal/{$name}.svg"); @endphp
<span aria-hidden="true" {{ $attributes->class('inline-block shrink-0 bg-current') }}
    style="-webkit-mask: url('{{ $url }}') center / contain no-repeat; mask: url('{{ $url }}') center / contain no-repeat;"></span>
