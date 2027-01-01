<?php

declare(strict_types=1);

namespace App\Modules\Tracking\Listeners;

use App\Modules\Assessment\Events\SubmissionWithdrawn;
use App\Modules\Tracking\Jobs\RecalculateStudentProgressJob;
use App\Modules\Tracking\Models\LearningEvent;

final class RecordSubmissionWithdrawn
{
    public function handle(SubmissionWithdrawn $event): void
    {
        $submission = $event->submission;
        $project = $submission->expectedEvidence->phase->project;

        LearningEvent::create([
            'student_id' => $submission->student_id,
            'project_id' => $project->id,
            'event_type' => 'submission_withdrawn',
            'payload' => [
                'submission_id' => $submission->id,
                'expected_evidence_id' => $submission->expected_evidence_id,
            ],
            'occurred_at' => now(),
        ]);

        RecalculateStudentProgressJob::dispatch($submission->student, $project);
    }
}
