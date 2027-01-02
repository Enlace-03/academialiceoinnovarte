<?php

declare(strict_types=1);

namespace App\Modules\Tracking\Listeners;

use App\Modules\Community\Events\ForumPostUnliked;
use App\Modules\Tracking\Jobs\RecalculateStudentProgressJob;
use App\Modules\Tracking\Models\LearningEvent;

final class RecordForumPostUnliked
{
    public function handle(ForumPostUnliked $event): void
    {
        // Solo cuentan los estudiantes: un docente que participa no acumula avance.
        if (! $event->user->hasRole('student')) {
            return;
        }

        // Un foro sin proyecto queda en el log, pero no mueve ningún avance.
        $project = $event->post->thread?->project;


        LearningEvent::create([
            'student_id' => $event->user->id,
            'project_id' => $project?->id,
            'event_type' => 'forum_post_unliked',
            'payload' => ['forum_post_id' => $event->post->id],
            'occurred_at' => now(),
        ]);

        if ($project !== null) {
            RecalculateStudentProgressJob::dispatch($event->user, $project);
        }
    }
}
