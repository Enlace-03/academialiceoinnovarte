<?php

declare(strict_types=1);

namespace App\Modules\Communication\Listeners;

use App\Modules\Communication\Actions\ResolveStudentNotificationRecipientsAction;
use App\Modules\Communication\Notifications\NewProjectPublished;
use App\Modules\Project\Events\ProjectPublished;
use App\Modules\Project\Support\ProjectStudents;
use Illuminate\Contracts\Queue\ShouldQueue;

final class NotifyStudentsOfNewProject implements ShouldQueue
{
    public function handle(ProjectPublished $event): void
    {
        $students = ProjectStudents::query($event->project)->with(['schoolGrade.cycle', 'guardians'])->get();

        foreach ($students as $student) {
            foreach (app(ResolveStudentNotificationRecipientsAction::class)->execute($student) as $recipient) {
                $recipient->notify(new NewProjectPublished($event->project, $student));
            }
        }
    }
}
