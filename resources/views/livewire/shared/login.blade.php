{{--
    Login (Figma "Plataforma Innovartec", frame "Inicio de sesión" 31:563).
    Mismo formulario y mismas propiedades de siempre (email/password/
    errorMessage); solo cambia la presentación. El campo "Usuario" del diseño
    es el correo (TODO.md #36: acceso con nombre de usuario).
--}}
@php
    $img = fn (string $file) => asset('images/innovartec/'.$file);

    $socials = array_filter(config('innovartec.socials'), fn (array $social) => filled($social['url']));

    $inputClass = 'h-[60px] w-full rounded-[10px] border border-innov-title bg-innov-bg pl-[56px] text-sm font-medium sm:pl-[60px] sm:text-lg text-innov-ink placeholder:text-[#747272] shadow-[inset_0_4px_4px_rgba(0,0,0,0.25)] focus:border-innov-purple focus:outline-none focus:ring-2 focus:ring-innov-purple/40';
    $focus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-innov-purple';
@endphp

{{--
    En escritorio (lg+) el diseño se dibuja en un lienzo fijo de 1440×1024 (el
    tamaño del frame de Figma) y se escala para que quepa entero en la
    ventana, sin scroll. Por debajo de lg es la columna normal del móvil.
--}}
<div
    x-data="{ scale: 1, fit() { const w = window.innerWidth, h = window.innerHeight; this.scale = w < 1024 ? 1 : Math.min(1.4, w / 1440, h / 1024) } }"
    x-init="fit()"
    x-on:resize.window="fit()"
    class="lg:flex lg:h-dvh lg:items-center lg:justify-center lg:overflow-hidden"
>
<div x-bind:style="scale !== 1 ? 'transform: scale(' + scale + ')' : ''" class="mx-auto grid min-h-screen w-full items-center px-6 py-8 sm:px-12 lg:h-[1024px] lg:min-h-0 lg:w-[1440px] lg:shrink-0 lg:grid-cols-[minmax(0,1fr)_480px] lg:px-20 lg:py-0">
    {{-- Columna izquierda: marca y mensajes (solo escritorio) --}}
    <section class="relative hidden h-[1024px] lg:block">
        {{-- Recorte exacto de la palabra "InnovArTec" del PNG (x 88-1204, y 1000-1182 de 1278x1230). --}}
        <a href="{{ route('welcome') }}" class="absolute left-0 top-[252px] block aspect-[1116/182] w-[508px] overflow-hidden {{ $focus }}">
            <img src="{{ $img('logo-completo.png') }}" alt="InnovArTec, volver al inicio" class="absolute left-[-7.89%] top-[-549.5%] h-[675.8%] w-[114.5%] max-w-none">
        </a>

        <p class="absolute left-0 top-[351px] whitespace-nowrap text-[32px] font-extrabold leading-[44px] text-innov-purple">Una plataforma para aprender, crear y descubrir</p>

        <p class="absolute left-0 top-[435px] w-[392px] text-2xl leading-9">Todo lo que nuestra comunidad educativa necesita, en un solo lugar.</p>

        <div class="absolute left-0 top-[531px] flex h-[122px] w-[392px] items-center justify-center gap-2 rounded-[10px] bg-innov-purple-soft px-3 py-2.5">
            <img src="{{ $img('icon-corazon.svg') }}" alt="" class="size-[72px] shrink-0">
            <p class="w-[292px] text-[22px] leading-[30px] text-innov-purple">Cada idea, cada aprendizaje y cada encuentro nos ayuda a crear algo increíble.</p>
        </div>

        <img src="{{ $img('mascotas.png') }}" alt="" class="pointer-events-none absolute left-[360px] top-[407px] h-[397px] w-[453px] max-w-none rotate-[2.54deg] object-contain">

        <ul class="absolute left-[-4px] top-[905px] flex gap-1.5" aria-label="Redes del colegio">
            @foreach ($socials as $social)
                <li>
                    <a href="{{ $social['url'] }}" aria-label="{{ $social['label'] }}" target="_blank" rel="noopener noreferrer" class="block rounded-md transition hover:brightness-75 {{ $focus }}">
                        <img src="{{ $img($social['icon']) }}" alt="" class="size-[38px]">
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Columna derecha: tarjeta de login --}}
    <section class="mx-auto w-full max-w-[480px] rounded-[27px] bg-white px-[30px] pb-9 pt-9 shadow-[4px_4px_4px_rgba(0,0,0,0.25)] lg:min-h-[685px] lg:px-10">
        <a href="{{ route('welcome') }}" aria-label="Volver al inicio" class="relative mx-auto block h-[153px] w-[126px] overflow-hidden {{ $focus }}">
            <img src="{{ $img('logo-completo.png') }}" alt="InnovArTec" class="absolute left-[-32.26%] top-[-2.85%] h-[126.45%] w-[159.35%] max-w-none">
        </a>

        <h1 class="mt-3 text-center font-display text-[30px] leading-tight text-innov-purple sm:text-[40px] sm:leading-[48px]">¡Qué alegría verte!</h1>
        <p class="mt-1 text-center text-lg font-medium leading-7 sm:text-xl">Ingresa para continuar aprendiendo</p>

        @if ($errorMessage)
            <div role="alert" class="mt-4 rounded border border-red-200 bg-red-50 p-2 text-sm text-red-600">
                {{ $errorMessage }}
            </div>
        @endif

        <form wire:submit="login" class="mt-7" x-data="{ showPassword: false, forgot: false }">
            <div>
                <label for="login-email" class="mb-2 block text-lg font-bold leading-6">Usuario</label>
                <div class="relative">
                    <img src="{{ $img('icon-usuario.svg') }}" alt="" class="pointer-events-none absolute left-[14px] top-1/2 size-[34px] -translate-y-1/2">
                    <input id="login-email" type="text" wire:model="email" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="Escribe tu correo o tu usuario" class="{{ $inputClass }} pr-3">
                </div>
                @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div class="mt-6">
                <label for="login-password" class="mb-2 block text-lg font-bold leading-6">Contraseña</label>
                <div class="relative">
                    <img src="{{ $img('icon-candado.svg') }}" alt="" class="pointer-events-none absolute left-[14px] top-1/2 size-[34px] -translate-y-1/2">
                    <input id="login-password" wire:model="password" autocomplete="current-password" placeholder="Escribe tu contraseña" x-bind:type="showPassword ? 'text' : 'password'" type="password" class="{{ $inputClass }} pr-11 sm:pr-14">
                    <button type="button" x-on:click="showPassword = ! showPassword" x-bind:aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'" aria-label="Mostrar contraseña" class="absolute right-[14px] top-1/2 -translate-y-1/2 {{ $focus }}">
                        {{-- Ojo abierto = la contraseña se ve; ojo tachado = oculta. --}}
                        <img src="{{ $img('icon-ojo-cerrado.svg') }}" alt="" class="h-auto w-[29px]" x-bind:src="showPassword ? '{{ $img('icon-ojo.svg') }}' : '{{ $img('icon-ojo-cerrado.svg') }}'">
                    </button>
                </div>
                @error('password') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled" class="mt-8 flex h-14 w-full items-center justify-center rounded-[20px] bg-innov-green-strong text-[22px] font-extrabold text-white transition hover:brightness-90 disabled:opacity-60 {{ $focus }}">
                Iniciar sesión
            </button>

            {{-- Sin recuperación automática (TODO.md): la contraseña la restablece secretaría desde /admin. --}}
            <div class="mt-5 text-center">
                <button type="button" x-on:click="forgot = ! forgot" class="text-lg font-bold leading-6 text-innov-purple {{ $focus }}">Olvidé mi contraseña</button>
                <p x-show="forgot" x-cloak class="mt-2 text-sm text-innov-ink">Comunícate con secretaría para restablecerla.</p>
            </div>
        </form>
    </section>
</div>
</div>
