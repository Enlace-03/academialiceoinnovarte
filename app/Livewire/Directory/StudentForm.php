<?php

declare(strict_types=1);

namespace App\Livewire\Directory;

use App\Models\User;
use App\Modules\Identity\Actions\CreateStudentAction;
use App\Modules\Identity\Actions\SendAccessCredentialsAction;
use App\Modules\Identity\Actions\SetProfilePhotoAction;
use App\Modules\Identity\Actions\UpdateStudentAction;
use App\Modules\Identity\Models\DataAuthorization;
use App\Modules\Identity\Models\DataTreatmentConsent;
use App\Modules\Identity\Models\ParentStudent;
use App\Modules\Identity\Support\AccessEntry;
use App\Modules\Identity\Support\AuthorizationSummary;
use App\Modules\Institution\Models\SchoolGrade;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ventana de agregar y editar estudiante, con su acudiente y sus autorizaciones. */
class StudentForm extends Component
{
    use WithFileUploads;

    private const MAX_PHOTO_KB = 8192;

    public bool $open = false;

    #[Locked]
    public ?string $uuid = null;

    public string $name = '';

    public string $gradeId = '';

    public string $email = '';

    public string $document = '';

    public string $guardianName = '';

    public string $guardianEmail = '';

    public string $relationship = '';

    /** @var array<string, bool> */
    public array $authorizations = [];

    /** El consentimiento legal ya registrado no se puede desmarcar. */
    #[Locked]
    public bool $hasConsent = false;

    #[Locked]
    public bool $hasGuardian = false;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $photo = null;

    // Protegidas: las contraseñas no viajan en el estado del componente.
    protected array $access = [];

    protected array $notices = [];

    private function student(): ?User
    {
        if ($this->uuid === null) {
            $this->authorize('createStudent', User::class);

            return null;
        }

        $student = User::query()->where('uuid', $this->uuid)->active()->role('student')->firstOrFail();
        $this->authorize('updateStudent', $student);

        return $student;
    }

    #[On('student-form')]
    public function show(?string $uuid = null, ?int $gradeId = null): void
    {
        $this->resetValidation();
        $this->reset();
        $this->uuid = $uuid;
        $student = $this->student();
        $this->authorizations = array_fill_keys(array_keys(AuthorizationSummary::LABELS), false);

        if ($student === null) {
            $this->gradeId = (string) $gradeId;
            $this->open = true;

            return;
        }

        $this->name = $student->name;
        $this->gradeId = (string) $student->school_grade_id;
        $this->email = (string) $student->email;
        $this->document = (string) $student->document_number;
        $guardian = $student->primaryGuardian();

        if ($guardian !== null) {
            $this->hasGuardian = true;
            $this->guardianName = $guardian->name;
            $this->guardianEmail = (string) $guardian->email;
            $this->relationship = (string) $guardian->pivot->relationship;

            foreach (DataAuthorization::current($student, $guardian) as $type => $row) {
                $this->authorizations[$type] = $row->granted;
            }

            $this->hasConsent = DataTreatmentConsent::where('student_id', $student->id)->where('parent_id', $guardian->id)->exists();
            $this->authorizations['datos'] = $this->hasConsent;
        }

        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->reset();
    }

    public function save(): void
    {
        $student = $this->student();
        $this->email = mb_strtolower(trim($this->email));
        $this->guardianEmail = mb_strtolower(trim($this->guardianEmail));
        $needsGuardian = $student === null || (! $this->hasGuardian && $this->guardianEmail !== '');

        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'document' => [$student === null || $student->document_number !== null ? 'required' : 'nullable', 'string', 'max:30'],
            'gradeId' => ['required', Rule::exists('school_grades', 'id')->where('is_active', true)],
            'email' => $student === null ? ['nullable', 'email', 'max:191'] : ['nullable'],
            'guardianName' => [$needsGuardian || $this->hasGuardian ? 'required' : 'nullable', 'string', 'max:150'],
            'guardianEmail' => $needsGuardian ? ['required', 'email', 'max:191'] : ['nullable'],
            'relationship' => [$needsGuardian || $this->hasGuardian ? 'required' : 'nullable', Rule::in(array_keys(ParentStudent::RELATIONSHIP_OPTIONS))],
            'authorizations.*' => ['boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB],
        ], [], [
            'name' => 'nombre', 'document' => 'documento', 'gradeId' => 'grado', 'email' => 'correo del estudiante', 'guardianName' => 'nombre del acudiente',
            'guardianEmail' => 'correo del acudiente', 'relationship' => 'parentesco', 'photo' => 'foto',
        ]);

        $data = [
            'name' => $this->name,
            'gradeId' => (int) $this->gradeId,
            'email' => $this->email,
            'document' => $this->document,
            'guardianName' => $this->guardianName,
            'guardianEmail' => $this->guardianEmail,
            'relationship' => $this->relationship,
            'authorizations' => array_map('boolval', $this->authorizations),
        ];

        $created = null;

        if ($student === null) {
            $created = app(CreateStudentAction::class)->execute(auth()->user(), $data);
            $student = $created['student'];
            $guardian = $created['guardian'];
            $guardianPassword = $created['guardianPassword'];
        } else {
            ['guardian' => $guardian, 'guardianPassword' => $guardianPassword] = app(UpdateStudentAction::class)->execute(auth()->user(), $student, $data);
        }

        // La foto va aparte: si falla, la persona queda guardada y se puede reintentar.
        if ($this->photo !== null) {
            try {
                app(SetProfilePhotoAction::class)->execute(auth()->user(), $student->fresh(), $this->photo);
            } catch (ValidationException $e) {
                $this->notices[] = 'Los datos quedaron guardados, pero la foto no: '.collect($e->errors())->flatten()->first();
            }
        }

        $this->dispatch('directory-updated');
        $this->open = false;

        $accounts = [];

        if ($created !== null) {
            $accounts[] = [$student, $created['password']];

            if ($student->group_id === null) {
                $this->notices[] = 'Falta asignar el grupo para el chat y la entrega de sesión.';
            }

            if ($guardianPassword === null) {
                $this->notices[] = "El acudiente ya tenía cuenta: {$guardian->name}.";
            }
        }

        if ($guardianPassword !== null) {
            $accounts[] = [$guardian, $guardianPassword];
        }

        if ($accounts === []) {
            if ($this->notices !== []) {
                session()->flash('directory-notice', implode(' ', $this->notices));
            }

            return;
        }

        // Un solo correo al acudiente; al estudiante nunca se le envía.
        $sent = app(SendAccessCredentialsAction::class)->execute($guardian, array_map(
            fn (array $a): array => ['name' => $a[0]->name, 'login' => $a[0]->username ?? (string) $a[0]->email, 'password' => $a[1], 'mustChange' => $a[0]->hasTemporaryPassword()],
            $accounts,
        ));

        $this->access = array_map(fn (array $a): array => AccessEntry::make($a[0], $a[1], $guardian, $sent), $accounts);
    }

    public function render()
    {
        $grades = $this->open ? SchoolGrade::query()->where('is_active', true)->orderBy('level')->get() : collect();
        $siblings = '';
        $cycleChange = false;

        if ($this->open && $this->uuid !== null && ($student = $this->student())) {
            $guardian = $student->primaryGuardian();
            $siblings = $guardian?->children()->where('users.id', '!=', $student->id)->pluck('name')->join(', ') ?? '';
            $selected = $grades->firstWhere('id', (int) $this->gradeId);
            $cycleChange = $selected !== null && $student->schoolGrade !== null && $selected->cycle_id !== $student->schoolGrade->cycle_id;
        }

        return view('livewire.directory.student-form', [
            'access' => $this->access,
            'notices' => $this->notices,
            'grades' => $grades,
            'siblings' => $siblings,
            'cycleChange' => $cycleChange,
        ]);
    }
}
