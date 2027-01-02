<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Modules\Assessment\Models\Observation;
use App\Modules\Assessment\Support\AgendaNoteTypes;
use Illuminate\Notifications\Notification;

/** Campanita de la agenda. Nunca lleva el texto de la nota. */
final class AgendaNoteReceived extends Notification
{
    public function __construct(private readonly Observation $note) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $what = $this->note->isCall() ? 'uno' : 'una nota';
        $teacher = $this->note->teacher->name;
        $first = explode(' ', trim($this->note->student->name))[0];

        return [
            'type' => 'agenda_note_received',
            'observation' => $this->note->uuid,
            'title' => AgendaNoteTypes::ALL[$this->note->type]['label'],
            'message' => $notifiable->id === $this->note->student_id
                ? "{$teacher} te envió {$what}."
                : "{$teacher} envió {$what} sobre {$first}.",
            'action_url' => route('portal.agenda.show', $this->note->uuid),
        ];
    }
}
