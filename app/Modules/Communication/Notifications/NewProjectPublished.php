<?php

declare(strict_types=1);

namespace App\Modules\Communication\Notifications;

use App\Models\User;
use App\Modules\Project\Models\Project;
use Illuminate\Notifications\Notification;

/** Proyecto nuevo: solo campanita. Va al estudiante o, en ciclos 1 y 2, a sus acudientes. */
final class NewProjectPublished extends Notification
{
    public function __construct(
        public readonly Project $project,
        public readonly User $student,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $own = $notifiable->id === $this->student->id;

        return [
            'type' => 'project_published',
            'title' => $this->project->title,
            'student_name' => $own ? null : $this->student->name,
            'action_url' => $own ? route('student.projects.show', $this->project->uuid) : route('portal.home'),
        ];
    }
}
