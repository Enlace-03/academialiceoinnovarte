{{--
    Bienvenida, página "Misión y visión" (Figma frame 34:729). Solo invitados.
    Los cuatro botones de rol llevan al login: /login ya envía a cada rol a su
    pantalla.
--}}
@php
    $video = config('innovartec.mission_video');

    $card = 'relative min-h-[396px] rounded-[20px] bg-innov-orange-soft px-6 pb-8 pt-12 text-center text-lg leading-7 shadow-[0_4px_4px_rgba(0,0,0,0.25)] sm:px-11 sm:text-2xl sm:leading-9';
    $badge = 'absolute -top-[23px] left-1/2 flex h-[46px] w-[140px] -translate-x-1/2 items-center justify-center rounded-[20px] bg-innov-orange-strong font-display text-[30px] text-white';

    $roles = [
        ['label' => 'Equipo directivo', 'key' => 'directivos', 'class' => 'bg-innov-blue-soft text-innov-blue-ink'],
        ['label' => 'Docentes', 'key' => 'docentes', 'class' => 'bg-innov-yellow-soft text-innov-yellow-ink'],
        ['label' => 'Estudiantes', 'key' => 'estudiantes', 'class' => 'bg-innov-green-soft text-innov-green-ink'],
        ['label' => 'Familias', 'key' => 'familias', 'class' => 'bg-innov-teal-soft text-innov-teal-ink'],
    ];
@endphp

<x-layouts.guest title="Misión y visión — InnovArTec" body-class="bg-innov-bg">
    <div class="mx-auto w-[calc(100%-3rem)] max-w-[1280px] pb-20">
        <x-innovartec-public-header active="mission" />

        <main class="mt-8 lg:mt-10">
            <h1 class="sr-only">Misión y visión</h1>

            <x-innovartec-video
                :src="$video ? asset($video) : null"
                :poster="asset('images/innovartec/video-mision-portada.webp')"
                label="Video de la misión del Liceo Innovarte" />

            <div class="mt-[71px] grid gap-[63px] lg:grid-cols-2 lg:gap-10">
                <section class="{{ $card }}">
                    <h2 class="{{ $badge }}">MISIÓN</h2>
                    <div class="space-y-5">
                        <p>En el Liceo Innovarte, <strong>cada niño descubre que aprender puede ser una gran aventura.</strong></p>
                        <p>A través del arte, las ideas y el trabajo en equipo, <strong>fortalecemos sus emociones, creatividad y autonomía,</strong> para que aprendan a pensar, expresarse, convivir y <strong>transformar su entorno.</strong></p>
                    </div>
                </section>

                <section class="{{ $card }}">
                    <h2 class="{{ $badge }}">VISIÓN</h2>
                    <div class="space-y-5">
                        <p>En el Liceo Innovarte <strong>soñamos con una escuela que inspire a aprender con curiosidad, creatividad y propósito.</strong></p>
                        <p>Queremos formar una comunidad donde todos compartan conocimientos y, al crecer, nuestros estudiantes lleven consigo <strong>el valor de pensar diferente y aportar a un mundo más consciente y lleno de esperanza.</strong></p>
                    </div>
                </section>
            </div>

            <nav class="mt-12 grid gap-4 rounded-[20px] border border-innov-purple-border bg-innov-panel p-4 sm:grid-cols-2 sm:gap-6 sm:p-7 lg:grid-cols-4" aria-label="Ingresar según tu rol">
                @foreach ($roles as $role)
                    <x-innovartec-role-button :href="route('login')" :icon="'icon-rol-'.$role['key'].'.svg'" :chevron="'icon-chevron-'.$role['key'].'.svg'" :class="$role['class']">
                        @if ($role['key'] === 'directivos')
                            Equipo<br>directivo
                        @else
                            {{ $role['label'] }}
                        @endif
                    </x-innovartec-role-button>
                @endforeach
            </nav>
        </main>
    </div>
</x-layouts.guest>
