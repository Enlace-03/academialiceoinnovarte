<?php

declare(strict_types=1);

namespace App\Livewire\Directory;

use App\Models\User;
use App\Modules\Identity\Actions\DeactivateUserAction;
use App\Modules\Institution\Support\AcademicYear;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Directorio de docentes (directivos y docentes). */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class TeacherDirectory extends Component
{
    private const PER_PAGE = 12;

    #[Url]
    public string $q = '';

    public int $perPage = self::PER_PAGE;

    #[Locked]
    public ?string $deleting = null;

    #[On('directory-updated')]
    public function refreshList(): void {}

    private function deletable(string $uuid): User
    {
        $teacher = User::query()->where('uuid', $uuid)->active()->firstOrFail();
        $this->authorize('deactivateTeacher', $teacher);

        return $teacher;
    }

    public function askDelete(string $uuid): void
    {
        $this->deletable($uuid);
        $this->deleting = $uuid;
    }

    public function close(): void
    {
        $this->deleting = null;
    }

    public function delete(): void
    {
        app(DeactivateUserAction::class)->execute(auth()->user(), $this->deletable((string) $this->deleting));
        $this->deleting = null;
    }

    public function mount(): void
    {
        $this->authorize('viewDirectory', User::class);
    }

    public function updatedQ(): void
    {
        $this->perPage = self::PER_PAGE;
    }

    public function more(): void
    {
        $this->perPage += self::PER_PAGE;
    }

    public function render()
    {
        $this->authorize('viewDirectory', User::class);
        $search = trim($this->q);

        $query = User::query()->role('teacher')->active()
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhereHas('teacherProfile', fn (Builder $p) => $p->where('title', 'like', "%{$search}%"))));

        $total = (clone $query)->count();

        $teachers = $query
            ->with([
                'teacherProfile',
                'gradeAssignments' => fn ($a) => $a->where('year', AcademicYear::current())->with('schoolGrade'),
            ])
            // Quien es docente se ve primero.
            ->orderByRaw('users.id = ? desc', [auth()->id()])
            ->orderBy('name')
            ->limit($this->perPage)
            ->get();

        return view('livewire.directory.teacher-directory', [
            'teachers' => $teachers,
            'total' => $total,
            'search' => $search,
            'toDelete' => $this->deleting ? $this->deletable($this->deleting) : null,
        ]);
    }
}
