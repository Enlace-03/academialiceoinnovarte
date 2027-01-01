<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'InnovArTec — Liceo Innovarte' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=nunito:500,500i,700,800|fredoka-one:400&display=swap" rel="stylesheet">
    <style>:root { --font-nunito: 'Nunito'; --font-fredoka-one: 'Fredoka One'; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-innov-cream font-body text-innov-ink">
    @php
        $user = auth()->user();
        $navigation = app(\App\Modules\Shared\Support\PortalNavigation::class);
        $sections = $navigation->sections($user);
        $delivered = session('active_grant_id') !== null;
        $menuItem = 'block w-full px-4 py-2 text-left font-bold hover:bg-innov-bg';
    @endphp

    <div class="flex min-h-screen flex-col" x-data="{ menu: false, logout: false }">
        <header class="relative z-30 flex h-[72px] shrink-0 items-center justify-between gap-3 bg-white px-4 shadow-[0_4px_4px_rgba(0,0,0,0.25)] lg:h-[152px] lg:px-[37px]">
            <div class="flex items-center gap-3">
                <button type="button" x-on:click="menu = true" x-bind:aria-expanded="menu" aria-label="Abrir menú" class="rounded-md p-1 text-2xl leading-none lg:hidden">&#9776;</button>
                <a href="{{ route('portal.home') }}" wire:navigate class="flex items-center gap-2 lg:gap-0" aria-label="InnovArTec, ir al escritorio">
                    <img src="{{ asset('images/innovartec/portal/logo-mascota.webp') }}" alt="" class="h-11 w-auto lg:h-[88px]">
                    <img src="{{ asset('images/innovartec/portal/logo-palabra.webp') }}" alt="" class="hidden h-6 w-auto sm:block lg:h-[45px]">
                </a>
            </div>

            <div class="flex items-center gap-4">
                <livewire:shared.notification-bell />

                <div class="relative" x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-label="Mi cuenta" class="block rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-innov-purple">
                        <x-portal.avatar :user="$user" class="size-11 text-lg lg:size-[77px] lg:text-3xl" />
                    </button>
                    <div x-show="open" x-cloak class="absolute right-0 mt-2 w-60 overflow-hidden rounded-[10px] border border-innov-purple bg-white py-1 shadow-lg">
                        <p class="border-b border-innov-line px-4 py-2 text-sm font-extrabold">{{ $user->name }}</p>
                        <a href="{{ route('profile.show') }}" wire:navigate class="{{ $menuItem }}">Mi perfil</a>
                        @unless ($delivered)
                            @can('updateOwnPhoto', $user)
                                <a href="{{ route('profile.show', ['ventana' => 'foto']) }}" wire:navigate class="{{ $menuItem }}">Cambiar foto</a>
                            @endcan
                            <a href="{{ route('profile.show', ['ventana' => 'clave']) }}" wire:navigate class="{{ $menuItem }}">Cambiar contraseña</a>
                        @endunless
                        @if ($user->isStaff())
                            <a href="{{ \Filament\Facades\Filament::getPanel('academic')->getUrl() }}" class="{{ $menuItem }}">Gestión avanzada</a>
                        @endif
                        <button type="button" x-on:click="open = false; logout = true" class="{{ $menuItem }} text-red-600">
                            {{ $delivered ? 'Terminar clase' : 'Cerrar sesión' }}
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex flex-1">
            <aside class="hidden shrink-0 rounded-b-[10px] border border-t-0 border-innov-purple bg-innov-bg lg:block lg:w-[248px] xl:w-[314px]">
                <x-portal.sidebar :sections="$sections" />
            </aside>

            <div x-show="menu" x-cloak class="fixed inset-0 z-40 bg-[#2c2c2c8c] lg:hidden" x-on:click.self="menu = false" x-on:keydown.escape.window="menu = false">
                <aside x-trap.noscroll="menu" class="h-full w-72 max-w-[85vw] overflow-y-auto bg-innov-bg">
                    <button type="button" x-on:click="menu = false" aria-label="Cerrar menú" class="mt-3 mr-3 ml-auto block rounded-md px-2 text-2xl leading-none">&times;</button>
                    <x-portal.sidebar :sections="$sections" />
                </aside>
            </div>

            <div class="flex min-w-0 flex-1 flex-col">
                <main class="w-full flex-1 px-4 py-8 lg:px-[55px]">
                    <div class="{{ $maxWidth ?? 'max-w-[1010px]' }}">
                        {{ $slot }}
                    </div>
                </main>

                <footer class="flex justify-end gap-1 px-4 pb-6 lg:px-[55px]">
                    @foreach (config('innovartec.socials') as $social)
                        @if ($social['url'])
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}">
                                <img src="{{ asset('images/innovartec/'.$social['icon']) }}" alt="" class="size-7">
                            </a>
                        @endif
                    @endforeach
                </footer>
            </div>
        </div>

        <template x-if="logout">
            <x-portal.modal :title="$delivered ? '¿Quieres terminar la clase?' : '¿Quieres cerrar sesión?'" close="logout = false">
                <p class="font-medium">{{ $delivered ? 'Se terminará la clase en este equipo.' : 'Para volver a entrar tendrás que escribir tu correo y contraseña.' }}</p>
                <form method="POST" action="{{ route('logout') }}" class="flex flex-wrap justify-end gap-3">
                    @csrf
                    <x-portal.button variant="secondary" size="md" x-on:click="logout = false">Cancelar</x-portal.button>
                    <x-portal.button type="submit" size="md">{{ $delivered ? 'Sí, terminar clase' : 'Sí, cerrar sesión' }}</x-portal.button>
                </form>
            </x-portal.modal>
        </template>
    </div>

    @include('layouts.partials.restore-hash')
    @livewireScripts
</body>
</html>
