{{--
    "Datos de acceso": se ve una sola vez. Se cierra solo con "Listo" (ni Escape ni
    tocando afuera). $accounts: name, login, password, sentTo (null si no se envió).
--}}
@props(['accounts', 'close' => '$wire.close()', 'notices' => []])
<div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#2c2c2c8c] p-4">
    <div role="dialog" aria-modal="true" aria-label="Datos de acceso" x-trap.noscroll="true"
        class="my-auto flex max-h-full w-full max-w-[560px] flex-col gap-4 overflow-y-auto rounded-[20px] bg-white px-5 py-6 text-left text-innov-ink shadow-[0_8px_24px_rgba(0,0,0,0.25)] sm:px-7">
        <h2 class="text-2xl font-extrabold">Datos de acceso</h2>
        <p class="rounded-[10px] border border-innov-orange bg-[#fff6e6] px-4 py-3 text-sm font-extrabold">Anótalos ahora: no se vuelven a mostrar.</p>
        @foreach ($notices as $notice)
            <p class="text-sm font-medium">{{ $notice }}</p>
        @endforeach
        @foreach ($accounts as $account)
            <div class="flex flex-col gap-1 rounded-[10px] border border-innov-ink p-4">
                <p class="font-extrabold break-words">{{ $account['name'] }}</p>
                <p class="text-sm break-all">Usuario o correo: <strong>{{ $account['login'] }}</strong></p>
                <div class="flex flex-wrap items-center gap-2" x-data="{ copied: false }">
                    <span class="text-sm">Contraseña: <strong class="font-mono text-base select-all">{{ $account['password'] }}</strong></span>
                    <button type="button" x-on:click="copyText(@js($account['password']), $el).then(() => copied = true)"
                        class="inline-flex min-h-11 cursor-pointer items-center gap-1 rounded-[40px] border border-innov-title px-3 text-sm font-extrabold text-innov-title sm:min-h-0 sm:py-1">
                        <span x-text="copied ? 'Copiada' : 'Copiar'">Copiar</span>
                    </button>
                </div>
                <p class="text-sm font-medium">{{ ($account['mustChange'] ?? true) ? 'Al entrar deberá cambiarla.' : 'No tiene que cambiarla.' }}</p>
                <p class="text-sm text-innov-muted">
                    {{ $account['sentTo'] ? "Enviada a {$account['sentTo']}" : 'No se pudo enviar el correo. Entrega estos datos en persona.' }}
                </p>
            </div>
        @endforeach
        <div class="flex justify-end">
            <x-portal.button size="md" x-on:click="{{ $close }}" class="max-sm:min-h-11">Listo</x-portal.button>
        </div>
    </div>
</div>
