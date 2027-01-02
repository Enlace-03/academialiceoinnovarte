<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostTypes;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Correo a un acudiente. No lleva el enlace de la reunión virtual: ese se ve al entrar. */
final class StaffPostFamilyMail extends Notification implements ShouldQueue
{
    use Queueable;

    public readonly string $kind;

    public readonly string $title;

    public readonly ?string $when;

    public readonly string $url;

    /** @param  'new'|'changed'|'cancelled'  $reason */
    public function __construct(StaffPost $post, public readonly string $reason = 'new')
    {
        $this->kind = StaffPostTypes::ALL[$post->type]['label'];
        $this->title = $post->title;
        $this->when = $post->isMeeting()
            ? $post->meeting_date->locale('es')->translatedFormat('l j \d\e F').' a las '.substr((string) $post->meeting_time, 0, 5)
            : null;
        $this->url = url('/foros/directivos/'.$post->uuid);
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $lead = match ($this->reason) {
            'changed' => 'Cambió: ',
            'cancelled' => 'Cancelada: ',
            default => '',
        };

        $mail = (new MailMessage)
            ->subject("{$lead}{$this->kind} — {$this->title}")
            ->greeting('Hola')
            ->line(match ($this->reason) {
                'changed' => "Cambiaron los datos de \"{$this->title}\".",
                'cancelled' => "Se canceló \"{$this->title}\".",
                default => "{$this->kind} del colegio: \"{$this->title}\".",
            });

        if ($this->when !== null && $this->reason !== 'cancelled') {
            $mail->line('Fecha: '.$this->when.'.');
        }

        return $this->reason === 'cancelled' ? $mail : $mail->action('Ver en la plataforma', $this->url);
    }
}
