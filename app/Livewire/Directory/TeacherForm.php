<?php

declare(strict_types=1);

namespace App\Livewire\Directory;

use App\Models\User;
use App\Modules\Identity\Actions\CreateTeacherAction;
use App\Modules\Identity\Actions\SendAccessCredentialsAction;
use App\Modules\Identity\Actions\SetProfilePhotoAction;
use App\Modules\Identity\Actions\SetTeacherPermissionAction;
use App\Modules\Identity\Actions\UpdateTeacherAction;
use App\Modules\Identity\Support\AccessEntry;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use App\Modules\Institution\Support\AcademicYear;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ventana de crear y editar docente. Al crear muestra los datos de acceso una sola vez. */
class TeacherForm extends Component
{
    use WithFileUploads;

    private const MAX_PHOTO_KB = 8192;

    public bool $open = false;

    #[Locked]
    public ?string $uuid = null;

    public string $name = '';

    public string $title = '';

    public string $email = '';

    public string $thinkingFieldId = '';

    /** @var array<int, string> */
    public array $gradeIds = [];

    public string $directorGradeId = '';

    public string $bio = '';

    public bool $canChangeOthersRubrics = false;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $photo = null;

    // Protegidas: la contraseña no viaja en el estado del componente.
    protected ?array $access = null;

    protected ?string $photoWarning = null;

    private function teacher(): ?User
    {
        if ($this->uuid === null) {
            $this->authorize('createTeacher', User::class);

            return null;
        }

        $teacher = User::query()->where('uuid', $this->uuid)->active()->firstOrFail();
        $this->authorize('updateTeacher', $teacher);

        return $teacher;
    }

    #[On('teacher-form')]
    public function show(?string $uuid = null): void
    {
        $this->resetValidation();
        $this->reset();
        $this->uuid = $uuid;
        $teacher = $this->teacher()?->load('teacherProfile', 'gradeAssignments');

        if ($teacher !== null) {
            $assignments = $teacher->gradeAssignments->where('year', AcademicYear::current());
            $this->name = $teacher->name;
            $this->email = (string) $teacher->email;
            $this->title = (string) $teacher->teacherProfile?->title;
            $this->bio = (string) $teacher->teacherProfile?->bio;
            $this->thinkingFieldId = (string) $teacher->teacherProfile?->thinking_field_id;
            $this->gradeIds = $assignments->pluck('school_grade_id')->map(fn ($id) => (string) $id)->values()->all();
            $this->directorGradeId = (string) $assignments->firstWhere('is_director', true)?->school_grade_id;
            $this->canChangeOthersRubrics = $teacher->hasDirectPermission('rubrics.update.all');
        }

        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->reset();
    }

    public function toggleCycle(int $cycleId): void
    {
        $ids = SchoolGrade::query()->where('cycle_id', $cycleId)->where('is_active', true)->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->gradeIds = array_diff($ids, $this->gradeIds) === []
            ? array_values(array_diff($this->gradeIds, $ids))
            : array_values(array_unique([...$this->gradeIds, ...$ids]));
    }

    public function save(): void
    {
        $teacher = $this->teacher();
        $this->email = mb_strtolower(trim($this->email));

        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => $teacher === null ? ['required', 'email', 'max:191'] : ['nullable'],
            'title' => ['nullable', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'thinkingFieldId' => ['nullable', 'integer', 'exists:thinking_fields,id'],
            'gradeIds' => ['required', 'array', 'min:1'],
            'directorGradeId' => ['nullable', 'integer'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB],
        ], ['gradeIds.required' => 'Marca al menos un grado.'], [
            'name' => 'nombre', 'email' => 'correo', 'title' => 'título', 'bio' => 'descripción', 'photo' => 'foto',
        ]);

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'title' => $this->title,
            'bio' => $this->bio,
            'thinkingFieldId' => $this->thinkingFieldId === '' ? null : (int) $this->thinkingFieldId,
            'gradeIds' => $this->gradeIds,
            'directorGradeId' => $this->directorGradeId === '' ? null : (int) $this->directorGradeId,
        ];

        $password = null;

        if ($teacher === null) {
            [$teacher, $password] = app(CreateTeacherAction::class)->execute(auth()->user(), $data);
        } else {
            app(UpdateTeacherAction::class)->execute(auth()->user(), $teacher, $data);
        }

        if (SetTeacherPermissionAction::canGrant(auth()->user(), 'rubrics.update.all')) {
            app(SetTeacherPermissionAction::class)->execute(auth()->user(), $teacher, 'rubrics.update.all', $this->canChangeOthersRubrics);
        }

        // La foto va aparte: si falla, la persona queda guardada y se puede reintentar.
        if ($this->photo !== null) {
            try {
                app(SetProfilePhotoAction::class)->execute(auth()->user(), $teacher, $this->photo);
            } catch (ValidationException $e) {
                $this->photoWarning = 'El docente quedó guardado, pero la foto no: '.collect($e->errors())->flatten()->first();
            }
        }

        $this->dispatch('directory-updated');

        if ($password === null) {
            $this->open = false;

            if ($this->photoWarning !== null) {
                session()->flash('directory-notice', $this->photoWarning);
            }

            return;
        }

        $sent = app(SendAccessCredentialsAction::class)->execute($teacher, [
            ['name' => $teacher->name, 'login' => (string) $teacher->email, 'password' => $password],
        ]);
        $this->access = AccessEntry::make($teacher, $password, $teacher, $sent);
        $this->open = false;
    }

    public function render()
    {
        return view('livewire.directory.teacher-form', [
            'access' => $this->access,
            'photoWarning' => $this->photoWarning,
            'canGrantRubrics' => $this->open && SetTeacherPermissionAction::canGrant(auth()->user(), 'rubrics.update.all'),
            'cycles' => $this->open ? Cycle::query()->orderBy('order')->with(['schoolGrades' => fn ($g) => $g->where('is_active', true)->orderBy('level')])->get() : collect(),
            'fields' => $this->open ? ThinkingField::query()->orderBy('order')->get() : collect(),
        ]);
    }
}
