<x-filament::section>
    <x-slot name="heading">Datos de acceso</x-slot>
    <x-slot name="description">Anótalos ahora: no se vuelven a mostrar. {{ ($access['mustChange'] ?? true) ? 'Al entrar, la persona deberá cambiar la contraseña.' : 'No tiene que cambiar la contraseña.' }}</x-slot>
    <p><strong>{{ $access['name'] }}</strong></p>
    <p>Usuario o correo: <strong>{{ $access['login'] }}</strong></p>
    <p>Contraseña: <strong style="font-family: monospace; user-select: all">{{ $access['password'] }}</strong></p>
    <p>{{ $access['sentTo'] ? "Enviada a {$access['sentTo']}" : 'No se pudo enviar el correo. Entrega estos datos en persona.' }}</p>
</x-filament::section>
