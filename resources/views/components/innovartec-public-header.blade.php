{{--
    Encabezado de las páginas públicas (Figma frames 8:3 y 34:729): redes,
    navegación y botón de inicio de sesión. $active: 'model' | 'mission'.
--}}
@props(['active'])

@php
    $socials = array_filter(config('innovartec.socials'), fn (array $social) => filled($social['url']));

    $links = [
        'model' => ['label' => 'Modelo pedagógico', 'href' => route('welcome')],
        'mission' => ['label' => 'Misión y visión', 'href' => route('welcome.mission')],
    ];
@endphp

<header class="flex flex-wrap items-center gap-y-5 pt-6 lg:flex-nowrap lg:pt-[52px]">
    <ul class="order-1 flex gap-1.5" aria-label="Redes del colegio">
        @foreach ($socials as $social)
            <li>
                <a href="{{ $social['url'] }}" aria-label="{{ $social['label'] }}" target="_blank" rel="noopener noreferrer" class="block rounded-md transition hover:brightness-75 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-innov-purple">
                    <img src="{{ asset('images/innovartec/'.$social['icon']) }}" alt="" class="size-[38px]">
                </a>
            </li>
        @endforeach
    </ul>

    <nav class="order-3 w-full lg:order-2 lg:ml-14 lg:w-auto" aria-label="Información del colegio">
        <ul class="flex flex-wrap gap-x-5 gap-y-3 text-base sm:gap-x-11 sm:text-xl">
            @foreach ($links as $key => $link)
                <li>
                    <a href="{{ $link['href'] }}" @if ($active === $key) aria-current="page" @endif
                        @class([
                            'block border-b-4 pb-1 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-innov-purple',
                            'border-innov-purple font-extrabold text-innov-purple' => $active === $key,
                            'border-transparent font-medium text-innov-ink hover:text-innov-purple' => $active !== $key,
                        ])>{{ $link['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </nav>

    <a href="{{ route('login') }}" class="order-2 ml-auto flex h-11 shrink-0 items-center justify-center rounded-[20px] bg-innov-green-strong px-4 text-base font-extrabold text-white transition hover:brightness-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-innov-green-strong sm:h-14 sm:w-[220px] sm:text-[22px] lg:order-3">
        Iniciar sesión
    </a>
</header>
