<?php

declare(strict_types=1);

namespace App\Livewire\Staff;

use App\Modules\Community\Actions\CreateSchoolEventAction;
use App\Modules\Community\Actions\UpdateSchoolEventAction;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Community\Support\SchoolEventPresentation;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Rules\ValidDocumentUpload;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ventana de crear y editar evento. Avisa al calendario con 'event-saved'. */
class EventForm extends Component
{
    use WithFileUploads;

    private const MAX_PHOTO_KB = 8192;

    private const MAX_DOCUMENT_KB = 10240;

    #[Locked]
    public ?string $eventUuid = null;

    public string $title = '';

    public string $type = '';

    public string $startDate = '';

    public string $endDate = '';

    public bool $multiDay = false;

    public string $startTime = '';

    public string $endTime = '';

    public string $place = '';

    public bool $forTeachers = false;

    public bool $forFamilies = false;

    public bool $forStudents = false;

    /** Solo para mostrar el error de "¿Quiénes participan?". */
    #[Locked]
    public ?string $participants = null;

    /** 'all' o 'some'. */
    public string $gradeScope = 'all';

    /** @var array<int, string> */
    public array $gradeIds = [];

    public string $description = '';

    public string $link = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $upload = null;

    public bool $removeFile = false;

    public function mount(?string $eventUuid = null, ?string $date = null): void
    {
        $this->eventUuid = $eventUuid;
        $event = $this->authorizedEvent();

        if ($event === null) {
            $this->startDate = (string) $date;

            return;
        }

        $this->title = $event->title;
        $this->type = $event->type;
        $this->startDate = $event->start_date->toDateString();
        $this->multiDay = $event->isMultiDay();
        $this->endDate = $this->multiDay ? $event->end_date->toDateString() : '';
        $this->startTime = substr((string) $event->start_time, 0, 5);
        $this->endTime = substr((string) $event->end_time, 0, 5);
        $this->place = (string) $event->place;
        $this->forTeachers = $event->for_teachers;
        $this->forFamilies = $event->for_families;
        $this->forStudents = $event->for_students;
        $this->gradeIds = $event->grades->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->gradeScope = $this->gradeIds === [] ? 'all' : 'some';
        $this->description = (string) $event->description;
        $this->link = (string) $event->link_url;
    }

    /** El evento que se edita (null al crear), tras comprobar el permiso. */
    private function authorizedEvent(): ?SchoolEvent
    {
        if ($this->eventUuid === null) {
            Gate::authorize('create', SchoolEvent::class);

            return null;
        }

        $event = SchoolEvent::where('uuid', $this->eventUuid)->firstOrFail();
        Gate::authorize('update', $event);

        return $event;
    }

    public function toggleCycle(int $cycleId): void
    {
        $ids = SchoolGrade::where('cycle_id', $cycleId)->where('is_active', true)->pluck('id')->map(fn ($id) => (string) $id)->all();

        $this->gradeIds = array_diff($ids, $this->gradeIds) === []
            ? array_values(array_diff($this->gradeIds, $ids))
            : array_values(array_unique([...$this->gradeIds, ...$ids]));
    }

    public function discardFile(): void
    {
        if ($this->upload !== null) {
            $this->upload = null;

            return;
        }

        $this->removeFile = true;
    }

    public function updatedUpload(): void
    {
        $this->resetErrorBag('upload');
        $this->removeFile = false;
    }

    public function save(): void
    {
        $event = $this->authorizedEvent();
        $this->validateForm($event);

        $data = [
            'title' => $this->title,
            'type' => $this->type,
            'start_date' => $this->startDate,
            'end_date' => $this->multiDay ? $this->endDate : $this->startDate,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
            'place' => trim($this->place),
            'description' => trim($this->description),
            'for_teachers' => $this->forTeachers,
            'for_families' => $this->forFamilies,
            'for_students' => $this->forStudents,
            'link_url' => trim($this->link),
            'grade_ids' => $this->gradeScope === 'some' ? array_map('intval', $this->gradeIds) : [],
        ];

        $before = $event === null ? null : $this->schedule($event);

        try {
            $saved = $event === null
                ? app(CreateSchoolEventAction::class)->execute(auth()->user(), $data, $this->upload)
                : app(UpdateSchoolEventAction::class)->execute(auth()->user(), $event, $data, $this->upload, $this->removeFile);
        } catch (ValidationException $e) {
            // La compresión informa bajo 'photo'; aquí el campo se llama 'upload'.
            throw ValidationException::withMessages(['upload' => $e->validator->errors()->first()]);
        }

        $this->dispatch('event-saved', uuid: $saved->uuid, isNew: $event === null, rescheduled: $before !== null && $before !== $this->schedule($saved->fresh()));
    }

    private function schedule(SchoolEvent $event): array
    {
        return [$event->start_date->toDateString(), $event->end_date->toDateString(), substr((string) $event->start_time, 0, 5), substr((string) $event->end_time, 0, 5)];
    }

    private function validateForm(?SchoolEvent $event): void
    {
        $dateRules = ['required', 'date_format:Y-m-d'];

        if ($event === null || $event->start_date->toDateString() !== $this->startDate) {
            $dateRules[] = 'after_or_equal:'.SchoolEvent::today()->toDateString();
        }

        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(SchoolEvent::TYPES)],
            'startDate' => $dateRules,
            'startTime' => ['nullable', 'date_format:H:i'],
            'endTime' => ['nullable', 'date_format:H:i', function (string $attribute, mixed $value, Closure $fail): void {
                if ($this->startTime === '') {
                    $fail('Escribe primero la hora de inicio.');
                } elseif ($value <= $this->startTime) {
                    $fail('La hora de fin debe ser después de la de inicio.');
                }
            }],
            'place' => ['nullable', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
            'link' => ['nullable', 'url:http,https', 'max:2000'],
        ];

        if ($this->multiDay) {
            $rules['endDate'] = ['required', 'date_format:Y-m-d', 'after_or_equal:startDate', function (string $attribute, mixed $value, Closure $fail): void {
                if (strtotime($this->startDate) !== false && Carbon::parse($this->startDate)->addDays(366)->toDateString() < $value) {
                    $fail('El evento no puede durar más de un año.');
                }
            }];
        }

        if (! $this->forTeachers && ! $this->forFamilies && ! $this->forStudents) {
            $rules['participants'] = ['required'];
        }

        if ($this->gradeScope === 'some' && ($this->forFamilies || $this->forStudents)) {
            $allowed = SchoolGrade::where('is_active', true)->pluck('id')->merge($event?->grades->pluck('id') ?? [])->unique()->all();
            $rules['gradeIds'] = ['required', 'array', 'min:1'];
            $rules['gradeIds.*'] = [Rule::in($allowed)];
        }

        if ($this->upload !== null) {
            $rules['upload'] = str_starts_with((string) $this->upload->getMimeType(), 'image/')
                ? ['mimes:jpg,jpeg,png,gif,webp', 'max:'.self::MAX_PHOTO_KB]
                : ['mimes:pdf,docx,xlsx,pptx', new ValidDocumentUpload(), 'max:'.self::MAX_DOCUMENT_KB];
        }

        $this->validate($rules, [
            'title.required' => 'Escribe el nombre del evento.',
            'title.max' => 'El nombre puede tener máximo 150 caracteres.',
            'type.*' => 'Elige el tipo de evento.',
            'startDate.required' => 'Elige la fecha.',
            'startDate.date_format' => 'Elige una fecha válida.',
            'startDate.after_or_equal' => 'La fecha debe ser hoy o después.',
            'endDate.required' => 'Elige la fecha de fin.',
            'endDate.date_format' => 'Elige una fecha válida.',
            'endDate.after_or_equal' => 'La fecha de fin no puede ser antes de la de inicio.',
            'startTime.date_format' => 'Escribe una hora válida.',
            'endTime.date_format' => 'Escribe una hora válida.',
            'place.max' => 'El lugar puede tener máximo 191 caracteres.',
            'description.max' => 'La descripción puede tener máximo 2000 caracteres.',
            'link.url' => 'El link debe empezar por http:// o https://.',
            'link.max' => 'El link es demasiado largo.',
            'participants.required' => 'Elige quiénes participan.',
            'gradeIds.required' => 'Elige al menos un grado.',
            'gradeIds.min' => 'Elige al menos un grado.',
            'gradeIds.*.in' => 'Ese grado no está disponible.',
            'upload.mimes' => 'Sube una foto (JPG, PNG, GIF o WEBP) o un documento PDF, Word, Excel o PowerPoint.',
            'upload.max' => 'El archivo es demasiado grande.',
        ]);
    }

    public function render()
    {
        $event = $this->eventUuid === null ? null : SchoolEvent::where('uuid', $this->eventUuid)->first();

        return view('livewire.staff.event-form', [
            'types' => SchoolEventPresentation::for('teacher'),
            'cycles' => Cycle::query()->orderBy('order')
                ->with(['schoolGrades' => fn ($q) => $q->where(fn ($w) => $w->where('is_active', true)->orWhereIn('id', array_map('intval', $this->gradeIds)))->orderBy('level')])
                ->get()->filter(fn (Cycle $cycle) => $cycle->schoolGrades->isNotEmpty()),
            'currentFile' => $this->upload !== null
                ? $this->upload->getClientOriginalName()
                : ($this->removeFile ? null : $event?->original_filename),
            'minDate' => $event === null ? SchoolEvent::today()->toDateString() : null,
        ]);
    }
}
