<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Modules\Project\Models\Project;
use Illuminate\Notifications\Notification;

/** Aviso al docente antes del cierre de su proyecto: solo campanita. */
final class ProjectClosingSoon extends Notification
{
    public function __construct(
        public readonly Project $project,
        public readonly int $pendingStudents,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $date = $this->project->closes_on->locale('es')->translatedFormat('j \d\e F');
        $missing = $this->pendingStudents === 1
            ? 'Falta 1 estudiante por entregar.'
            : "Faltan {$this->pendingStudents} estudiantes por entregar.";

        return [
            'type' => 'project_closing',
            'title' => $this->project->title,
            'message' => "«{$this->project->title}» cierra el {$date}. {$missing} Después de esa fecha no podrán hacerlo.",
            'action_url' => url("/proyectos/{$this->project->uuid}/entregas"),
        ];
    }
}
