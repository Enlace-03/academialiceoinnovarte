{{--
    Bienvenida, página "Modelo pedagógico" (Figma frame "Inicio" 8:3). Vista
    Blade pura sin lógica: solo la ven invitados (ruta 'welcome', middleware
    guest). El logo conserva la animación en cascada propia (ver app.css).
--}}
@php
    $img = fn (string $file) => asset('images/innovartec/'.$file);

    $features = [
        ['text' => 'Entorno seguro', 'text2' => 'y confiable', 'icon' => 'icon-seguro.svg'],
        ['text' => 'Contenido educativo', 'text2' => 'de calidad', 'icon' => 'icon-educacion.svg'],
        ['text' => 'Herramientas', 'text2' => 'que inspiran', 'icon' => 'icon-estrella.svg'],
    ];
@endphp

<x-layouts.guest title="Modelo pedagógico — InnovArTec" body-class="bg-innov-bg">
    {{-- overflow-x-clip: el destello del logo sobresale de su caja. --}}
    <div class="overflow-x-clip">
        <div class="mx-auto w-[calc(100%-3rem)] max-w-[1280px] pb-20">
            <x-innovartec-public-header active="model" />

            <main class="mt-6 flex flex-col items-center">
                <div class="relative aspect-[500/481] w-full max-w-[500px]">
                    <x-innovartec-logo class="absolute inset-0 size-full" />
                    <img src="{{ $img('logo-completo.png') }}" alt="InnovArTec" class="logo-final absolute inset-0 size-full object-contain">
                    <div class="logo-flash pointer-events-none absolute -inset-[8%]" aria-hidden="true"></div>
                </div>

                <h1 class="mt-4 max-w-[900px] text-center text-[26px] font-extrabold italic leading-[34px] text-innov-purple sm:text-4xl sm:leading-[44px]">
                    “El arte de soñar y crear para transformar”
                </h1>

                <div class="mt-5 max-w-[900px] space-y-5 text-center text-lg leading-7 sm:text-2xl sm:leading-9">
                    <p>El arte en la escuela <strong>abre caminos para aprender, imaginar y transformar.</strong> Integra pensamiento, emoción y acción, convirtiendo el conocimiento en experiencias de creación y descubrimiento.</p>
                    <p>Una educación que reconoce <strong>el arte forma estudiantes creativos, críticos y capaces de transformar su entorno,</strong> conectando ciencia, cultura, lenguaje y vida.</p>
                </div>

                <img src="{{ $img('ilustracion-arte.webp') }}" width="1672" height="941"
                    alt="Niñas, niños y docentes creando arte juntos. El arte de soñar y crear para transformar."
                    class="mt-14 aspect-[1280/721] h-auto w-full rounded-[20px] object-cover sm:rounded-[40px]">

                <ul class="mt-12 grid w-full gap-4 sm:grid-cols-3 lg:gap-10">
                    @foreach ($features as $feature)
                        <li class="flex min-h-[92px] items-center justify-center gap-2 rounded-[10px] bg-white p-2.5 drop-shadow-[4px_4px_2px_rgba(0,0,0,0.25)] lg:gap-4">
                            <img src="{{ $img($feature['icon']) }}" alt="" class="size-[35px] shrink-0">
                            <span class="text-base font-bold leading-[26px] text-innov-purple lg:text-xl">{{ $feature['text'] }}<br>{{ $feature['text2'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </main>
        </div>
    </div>
</x-layouts.guest>
