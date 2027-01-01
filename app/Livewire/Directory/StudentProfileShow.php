<?php

declare(strict_types=1);

namespace App\Livewire\Directory;

use App\Models\User;
use App\Modules\Identity\Actions\DeactivateUserAction;
use App\Modules\Identity\Models\ParentStudent;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Identity\Support\AuthorizationSummary;
use App\Modules\Project\Models\Project;
use App\Modules\Tracking\Actions\AggregateThinkingFieldProgressAction;
use App\Modules\Tracking\Models\StudentProgress;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.portal', ['maxWidth' => 'max-w-[1010px]'])]
class StudentProfileShow extends Component
{
    #[Locked]
    public string $uuid;

    public function mount(User $user): void
    {
        $this->uuid = $user->uuid;
        $this->student();
    }

    public bool $deleting = false;

    #[On('directory-updated')]
    public function refreshProfile(): void {}

    public function askDelete(): void
    {
        $this->authorize('deactivateStudent', $this->student());
        $this->deleting = true;
    }

    public function close(): void
    {
        $this->deleting = false;
    }

    public function delete(): void
    {
        $student = $this->student();
        app(DeactivateUserAction::class)->execute(auth()->user(), $student);
        $this->redirectRoute('portal.groups', ['grado' => $student->schoolGrade?->level], navigate: true);
    }

    private function student(): User
    {
        $this->authorize('viewDirectory', User::class);
        $student = User::query()->where('uuid', $this->uuid)->active()->role('student')->first();
        abort_if($student === null, 404);
        $this->authorize('viewStudentProfile', $student);

        return $student;
    }

    public function render()
    {
        $student = $this->student()->load('schoolGrade.cycle', 'guardians');
        $primary = $student->primaryGuardian();
        $guardians = $student->guardians->sortBy(fn (User $g) => $g->is($primary) ? 0 : 1)->values();

        $projects = Project::query()
            ->where('cycle_id', $student->schoolGrade?->cycle_id)
            ->where('status', 'published')
            ->with('createdBy:id,name')
            ->orderByDesc('year')->orderByDesc('semester')->orderBy('title')
            ->get();

        return view('livewire.directory.student-profile-show', [
            'student' => $student,
            'director' => TeacherGradeAssignment::directorOf($student->school_grade_id),
            'guardians' => $guardians->map(fn (User $g) => [
                'name' => $g->name,
                'relationship' => ParentStudent::RELATIONSHIP_OPTIONS[$g->pivot->relationship] ?? $g->pivot->relationship,
            ]),
            'primaryName' => $guardians->count() > 1 ? $primary?->name : null,
            'fields' => app(AggregateThinkingFieldProgressAction::class)->execute($student),
            'projects' => $projects,
            'progress' => StudentProgress::query()->where('student_id', $student->id)->whereIn('project_id', $projects->pluck('id'))
                ->whereNull('phase_id')->get()->keyBy('project_id'),
            'canReset' => auth()->user()->can('resetPassword', $student) || ($primary !== null && auth()->user()->can('resetPassword', $primary)),
            'authorizations' => AuthorizationSummary::forStudent($student, $primary),
        ]);
    }
}
