<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Models\User;
use App\Modules\Project\Models\Phase;
use Illuminate\Support\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Enviada a 3 y 1 día antes de la fecha efectiva de una actividad (ActivityDueDate).
 * Ruteo (SendSubmissionDeadlineRemindersAction): estudiante en ciclos 3-4
 * recibe esta misma notificación directa (correo + plataforma); en ciclos
 * 1-2 la reciben los acudientes en su lugar -- solo por correo, vía via(),
 * porque el dashboard mínimo del acudiente (paso 0 de este hito) no tiene
 * campanita útil todavía más allá de su propia lista de pendientes.
 *
 * Destino (segunda vuelta): mismo criterio que EvaluationReceived --
 * estudiante -> ProjectShow anclado a la fase (#fase-{id}), acudiente ->
 * siempre su dashboard propio (/), nunca una vista de proyecto.
 */
final class SubmissionDeadlineReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Phase $phase,
        public readonly User $student,
        public readonly string $dueDate,
        public readonly int $thresholdDays,
    ) {}

    public function via(object $notifiable): array
    {
        return $notifiable->hasRole('student') ? ['mail', 'database'] : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $student = $this->student;
        $phaseName = $this->phase->name;
        $dueDate = Carbon::parse($this->dueDate)->format('d/m/Y');
        $isStudent = $notifiable->hasRole('student');

        $body = $isStudent
            ? "Tu entrega de la fase \"{$phaseName}\" vence en {$this->thresholdDays} día(s), el {$dueDate}."
            : "La entrega de {$student->name} para la fase \"{$phaseName}\" vence en {$this->thresholdDays} día(s), el {$dueDate}.";

        return (new MailMessage())
            ->subject('Recordatorio de entrega — Liceo Innovarte')
            ->greeting('Hola '.($isStudent ? $student->name : $notifiable->name))
            ->line($body)
            ->action($isStudent ? 'Ver evidencia pendiente' : 'Ir a mi panel', $this->actionUrl($notifiable))
            ->salutation('Saludos, Academia Liceo Innovarte');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'submission_deadline_reminder',
            'student_id' => $this->student->id,
            'phase_id' => $this->phase->id,
            'phase_name' => $this->phase->name,
            'due_date' => $this->dueDate,
            'threshold_days' => $this->thresholdDays,
            'action_url' => $this->actionUrl($notifiable),
        ];
    }

    private function actionUrl(object $notifiable): string
    {
        if (! $notifiable->hasRole('student')) {
            return route('portal.home');
        }

        return route('student.projects.show', $this->phase->project->uuid).'#fase-'.$this->phase->id;
    }
}
