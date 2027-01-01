<?php

declare(strict_types=1);

namespace App\Livewire\Directory;

use App\Filament\Academic\Resources\Students\StudentResource;
use App\Models\User;
use App\Modules\Community\Models\ChatMessage;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Support\AcademicYear;
use App\Modules\Shared\Support\PortalNavigation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Estudiantes por ciclo y grado (directivos y docentes). */
#[Layout('layouts.portal', ['maxWidth' => 'max-w-[1010px]'])]
class GroupDirectory extends Component
{
    private const PER_PAGE = 30;

    #[Url(as: 'grado')]
    public string $level = '';

    public string $q = '';

    public int $perPage = self::PER_PAGE;

    public function mount(): void
    {
        $this->authorize('viewDirectory', User::class);
    }

    public function showGrade(int $level): void
    {
        $this->level = (string) $level;
        $this->reset('q');
        $this->perPage = self::PER_PAGE;
    }

    public function updatedQ(): void
    {
        $this->perPage = self::PER_PAGE;
    }

    public function more(): void
    {
        $this->perPage += self::PER_PAGE;
    }

    /** El grado pedido; si no vale, el primero de los de quien es docente, o el primero activo. */
    private function currentGrade($grades): ?SchoolGrade
    {
        if (ctype_digit($this->level) && ($grade = $grades->firstWhere('level', (int) $this->level))) {
            return $grade;
        }

        $mine = TeacherGradeAssignment::query()->current()->where('user_id', auth()->id())->pluck('school_grade_id');

        return $grades->whereIn('id', $mine)->first() ?? $grades->first();
    }

    public function render()
    {
        $this->authorize('viewDirectory', User::class);

        $cycles = Cycle::query()->orderBy('order')
            ->with(['schoolGrades' => fn ($g) => $g->where('is_active', true)->orderBy('level')])
            ->get()->filter(fn (Cycle $c) => $c->schoolGrades->isNotEmpty());

        $grade = $this->currentGrade($cycles->flatMap->schoolGrades);
        $cycle = $grade ? $cycles->firstWhere('id', $grade->cycle_id) : null;
        $search = trim($this->q);

        $students = collect();
        $total = 0;

        if ($grade) {
            $query = User::query()->role('student')->active()->where('school_grade_id', $grade->id)
                ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"));
            $total = (clone $query)->count();
            $students = $query->with('guardians')->orderBy('name')->limit($this->perPage)->get();
        }

        $groups = $cycle
            ? Group::query()->where('cycle_id', $cycle->id)->where('year', AcademicYear::current())->orderBy('name')->get()
                ->filter(fn (Group $group) => Gate::allows('create', [ChatMessage::class, $group]))
            : collect();

        $withoutGrade = auth()->user()->can('students.update')
            ? User::query()->role('student')->active()->whereNull('school_grade_id')->count()
            : 0;

        return view('livewire.directory.group-directory', [
            'cycles' => $cycles,
            'cycle' => $cycle,
            'grade' => $grade,
            'director' => TeacherGradeAssignment::directorOf($grade?->id),
            'students' => $students,
            'total' => $total,
            'search' => $search,
            'groups' => $groups,
            'advancedUrl' => app(PortalNavigation::class)->academicUrl(StudentResource::class),
            'withoutGrade' => $withoutGrade,
        ]);
    }
}
