<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Modules\Community\Actions\ResolveMonthEventMarksAction;
use App\Modules\Community\Models\ChatMessage;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Support\ForumKinds;
use App\Modules\Community\Support\ForumListing;
use App\Modules\Community\Models\PrivateChatThread;
use App\Modules\Project\Actions\ResolvePendingEvidencesForStudentAction;
use App\Modules\Project\Models\Project;
use App\Modules\Tracking\Actions\AggregateThinkingFieldProgressAction;
use App\Modules\Tracking\Models\StudentProgress;
use Livewire\Component;

/** Escritorio del estudiante. Solo lectura: todo sale de datos ya calculados. */
class StudentDashboard extends Component
{
    public function render()
    {
        $student = auth()->user();
        abort_unless($student->hasRole('student'), 403);

        $projects = Project::query()
            ->forGrade($student->schoolGrade)
            ->where('status', 'published')
            ->with('createdBy:id,name')
            ->latest()
            ->get();

        $pending = app(ResolvePendingEvidencesForStudentAction::class);
        $upcoming = $pending->execute($student);
        $today = \Illuminate\Support\Carbon::parse(\App\Modules\Shared\Support\SchoolClock::today()->toDateString());
        $month = $pending->execute($student, $today->copy()->startOfMonth(), $today->copy()->endOfMonth());

        return view('livewire.student.student-dashboard', [
            'student' => $student,
            'next' => $upcoming->first(),
            'monthMarks' => collect($month)->reduce(function (array $marks, array $entry): array {
                $marks[$entry['due_date']->toDateString()]['entrega'] = ['class' => 'bg-innov-orange', 'text' => 'tiene entrega'];

                return $marks;
            }, app(ResolveMonthEventMarksAction::class)->execute($student, 'student')),
            'projects' => $projects->take(2)->map(fn (Project $project) => [
                'project' => $project,
                'progress' => StudentProgress::where('student_id', $student->id)->where('project_id', $project->id)
                    ->whereNull('phase_id')->value('progress_pct') ?? 0,
                'due' => $upcoming->first(fn (array $entry) => $entry['project']->id === $project->id)['due_date'] ?? null,
            ]),
            'fields' => app(AggregateThinkingFieldProgressAction::class)->execute($student),
            'threads' => ForumListing::ordered(ForumThread::query()
                ->visibleTo($student)
                ->where('forum_threads.is_hidden', false)
                ->where('kind', '!=', ForumKinds::TABLE)
                ->open())
                ->limit(2)
                ->get(),
            'groupMessage' => $student->group_id === null ? null : ChatMessage::query()
                ->where('group_id', $student->group_id)
                ->where('is_hidden', false)
                ->with('user:id,name')
                ->latest('id')
                ->first(),
            'privateThreads' => PrivateChatThread::query()
                ->whereIn('project_id', $projects->pluck('id'))
                ->where('type', 'individual')
                ->where('student_id', $student->id)
                ->with('project', 'messages')
                ->limit(2)
                ->get(),
        ]);
    }
}
