<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Datos de acceso. SIN ShouldQueue a propósito: las colas se guardan en la base y
 * la contraseña quedaría escrita en `jobs` o `failed_jobs`.
 */
final class AccessCredentials extends Notification
{
    /** @param  array<int, array{name: string, login: string, password: string}>  $accounts */
    public function __construct(public readonly array $accounts, private readonly int $days) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Tus datos de acceso — Liceo Innovarte')
            ->greeting("Hola {$notifiable->name}")
            ->line('Estos son los datos para entrar a la plataforma:');

        foreach ($this->accounts as $account) {
            $message->line("**{$account['name']}**")
                ->line("Usuario o correo: {$account['login']}")
                ->line("Contraseña temporal: {$account['password']}");
        }

        return $message
            ->action('Iniciar sesión', route('login'))
            ->line("Cada contraseña vence en {$this->days} días y hay que cambiarla al entrar.")
            ->line('Si no esperabas este mensaje, avísale al colegio.')
            ->salutation('Saludos, Academia Liceo Innovarte');
    }
}
