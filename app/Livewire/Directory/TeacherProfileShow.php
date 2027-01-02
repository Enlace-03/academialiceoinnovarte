<?php

declare(strict_types=1);

namespace App\Livewire\Directory;

use App\Filament\Academic\Resources\Projects\ProjectResource;
use App\Models\User;
use App\Modules\Identity\Support\AuthorizationSummary;
use App\Modules\Institution\Support\AcademicYear;
use App\Modules\Project\Models\Project;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class TeacherProfileShow extends Component
{
    private const MAX_PROJECTS = 5;

    #[Locked]
    public string $uuid;

    public function mount(User $user): void
    {
        $this->authorize('viewDirectory', User::class);
        $this->uuid = $user->uuid;
        $this->teacher();
    }

    #[On('directory-updated')]
    public function refreshProfile(): void {}

    private function teacher(): User
    {
        $teacher = User::query()->where('uuid', $this->uuid)->active()->role('teacher')->first();
        abort_if($teacher === null, 404);

        return $teacher;
    }

    public function render()
    {
        $this->authorize('viewDirectory', User::class);
        $viewer = auth()->user();
        $teacher = $this->teacher()->load([
            'teacherProfile.thinkingField',
            'gradeAssignments' => fn ($a) => $a->where('year', AcademicYear::current())->with('schoolGrade.cycle'),
        ]);

        $projects = Project::query()->where('created_by_user_id', $teacher->id)->where('status', 'published')->latest();
        $total = (clone $projects)->count();

        $directed = $teacher->gradeAssignments->where('is_director', true)->map(fn ($a) => $a->schoolGrade->level)->sort()->join(', ');
        $canSeePermissions = $viewer->is($teacher) || $viewer->hasAnyRole(['rector', 'coordinator', 'super_admin']);

        return view('livewire.directory.teacher-profile-show', [
            'teacher' => $teacher,
            'profile' => $teacher->teacherProfile,
            'directed' => $directed,
            'byCycle' => $teacher->gradeAssignments->sortBy(fn ($a) => $a->schoolGrade->level)->groupBy(fn ($a) => $a->schoolGrade->cycle_id),
            'projects' => $projects->limit(self::MAX_PROJECTS)->get()->map(fn (Project $p) => [
                'title' => $p->title,
                'url' => ProjectResource::canAccess() && Gate::allows('view', $p) ? ProjectResource::getUrl('index', panel: 'academic').'/'.$p->id : null,
            ]),
            'moreProjects' => max(0, $total - self::MAX_PROJECTS),
            'canReset' => $viewer->can('resetPassword', $teacher),
            'authorizations' => $canSeePermissions ? AuthorizationSummary::forTeacher($teacher) : null,
        ]);
    }
}
