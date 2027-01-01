<?php

declare(strict_types=1);

namespace App\Livewire\Student;

use App\Modules\Assessment\Actions\RegisterSubmissionAction;
use App\Modules\Assessment\Actions\WithdrawSubmissionAction;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\StudentPhaseSchedule;
use App\Modules\Shared\Support\YoutubeUrlDetector;
use App\Rules\ValidDocumentUpload;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * "Tu entrega": la actividad abierta dentro de Student\ProjectShow. Guardar
 * borrador, entregar, anular y corregir una devuelta.
 *
 * Los arreglos $keptExisting son input de cliente: es
 * RegisterSubmissionAction quien re-valida cada existing_id contra
 * $submission->attachments() antes de tocar nada.
 */
class EvidenceShow extends Component
{
    use WithFileUploads;

    /** KB, antes de comprimir -- mismo límite que ForumThreadShow. */
    private const MAX_PHOTO_KB = 8192;

    /**
     * KB. WAMP local tiene upload_max_filesize=2M / post_max_size=8M (por
     * debajo de este tope); producción sí lo permite (ver CLAUDE.md).
     */
    private const MAX_DOCUMENT_KB = 10240;

    private const ATTACHMENT_LABELS = ['photo' => 'Foto', 'document' => 'Archivo'];

    public Project $project;

    public ExpectedEvidence $evidence;

    public bool $editing = false;

    public string $textContent = '';

    /** @var array<\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $newPhotos = [];

    /** @var array<\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $newDocuments = [];

    public string $linkInput = '';

    /** 'link' o 'video'; vacío = campo de enlace cerrado. */
    public string $linkKind = '';

    /** @var array<int, array{url: string, is_youtube: bool}> */
    public array $newLinks = [];

    /** @var array<int, array{id: int, uuid: string, type: string, url: ?string, file_path: ?string, original_filename: ?string, is_youtube: bool}> */
    public array $keptExisting = [];

    public bool $confirming = false;

    #[Locked]
    public bool $justDelivered = false;

    #[Locked]
    public bool $draftSaved = false;

    public function mount(Project $project, ExpectedEvidence $evidence): void
    {
        abort_unless(auth()->user()->hasRole('student'), 403);

        $this->authorize('view', $project);

        if ($evidence->phase->project_id !== $project->id) {
            throw new NotFoundHttpException;
        }

        $this->project = $project;
        $this->evidence = $evidence->load(['phase', 'rubric.criteria']);

        $submission = $this->submission();
        $this->editing = $submission === null || $submission->status === 'draft';

        if ($submission?->status === 'draft') {
            $this->fillFrom($submission);
        }
    }

    public function submission(): ?Submission
    {
        return $this->evidence->submissions()
            ->where('student_id', auth()->id())
            ->with([
                'attachments',
                'evaluations' => fn ($query) => $query->where('evaluator_type', 'teacher')->with('results.rubricLevel'),
            ])
            ->first();
    }

    /**
     * Nivel logrado por criterio, solo cuando la entrega está calificada o
     * devuelta: la evaluación de una entrega reenviada es la anterior.
     *
     * @return array<int, \App\Modules\Assessment\Models\RubricLevel>
     */
    public function resultsByCriterion(): array
    {
        $submission = $this->submission();

        if (! in_array($submission?->status, ['evaluated', 'returned'], true)) {
            return [];
        }

        return $submission->evaluations->first()?->results
            ->mapWithKeys(fn ($result) => [$result->rubric_criterion_id => $result->rubricLevel])
            ->all() ?? [];
    }

    /**
     * Sale del estado de la entrega, no de si existe una evaluación.
     *
     * @return array{status: string, level?: \App\Modules\Assessment\Models\RubricLevel|null, feedback?: ?string}
     */
    public function evidenceState(): array
    {
        $submission = $this->submission();

        $status = match ($submission?->status) {
            null => 'pendiente',
            'draft' => 'borrador',
            'returned' => 'devuelta',
            'evaluated' => 'evaluada',
            default => 'entregada',
        };

        if (! in_array($status, ['devuelta', 'evaluada'], true)) {
            return ['status' => $status];
        }

        $evaluation = $submission->evaluations->first();

        return [
            'status' => $status,
            'level' => $status === 'evaluada' ? $evaluation?->consolidatedLevel() : null,
            'feedback' => $evaluation?->feedback,
            'feedback_attachment' => $evaluation?->attachment,
        ];
    }

    public function startResubmission(): void
    {
        $submission = $this->submission();

        abort_unless($submission !== null && $submission->status === 'returned', 403);

        $this->editing = true;
        $this->fillFrom($submission);
    }

    public function openLinkField(string $kind): void
    {
        $this->linkKind = $kind;
        $this->linkInput = '';
        $this->resetErrorBag('linkInput');
    }

    public function addLink(): void
    {
        $this->validate([
            'linkKind' => 'in:,link,video',
            'linkInput' => 'required|url:http,https|max:2000',
        ], [], ['linkInput' => 'enlace']);

        $detection = YoutubeUrlDetector::detect($this->linkInput);

        if ($this->linkKind === 'video' && ! $detection['isYoutube']) {
            $this->addError('linkInput', 'Por ahora los videos se entregan con un enlace de YouTube.');

            return;
        }

        $this->newLinks[] = ['url' => $this->linkInput, 'is_youtube' => $detection['isYoutube']];
        $this->linkInput = '';
        $this->linkKind = '';
        $this->draftSaved = false;
    }

    public function removeNewPhoto(int $index): void
    {
        unset($this->newPhotos[$index]);
        $this->newPhotos = array_values($this->newPhotos);
    }

    public function removeNewDocument(int $index): void
    {
        unset($this->newDocuments[$index]);
        $this->newDocuments = array_values($this->newDocuments);
    }

    public function removeNewLink(int $index): void
    {
        unset($this->newLinks[$index]);
        $this->newLinks = array_values($this->newLinks);
    }

    public function removeExisting(int $attachmentId): void
    {
        $this->keptExisting = array_values(
            array_filter($this->keptExisting, fn (array $attachment): bool => $attachment['id'] !== $attachmentId)
        );
    }

    public function saveDraft(): void
    {
        $this->register('draft');

        // Recarga desde la base: si se conservaran los nuevos, el siguiente
        // guardado los duplicaría.
        $this->fillFrom($this->submission());
        $this->draftSaved = true;
        $this->dispatch('submission-changed');
    }

    /** Abre la ventana de confirmación solo si el formulario es válido. */
    public function askToSubmit(): void
    {
        $this->draftSaved = false;
        $this->validateForm();

        if (trim($this->textContent) === '' && $this->attachmentsPayload() === []) {
            $this->addError('attachments', 'Agrega un texto, un archivo, una foto o un enlace antes de entregar.');

            return;
        }

        $this->confirming = true;
    }

    public function submit(): void
    {
        $this->confirming = false;
        $this->register('submitted');

        $this->editing = false;
        $this->resetForm();
        $this->justDelivered = true;
        $this->draftSaved = false;
        $this->dispatch('submission-changed');
    }

    public function closeDelivered(): void
    {
        $this->justDelivered = false;
    }

    public function withdraw(): void
    {
        $submission = $this->submission();

        abort_if($submission === null, 404);

        $this->justDelivered = false;

        app(WithdrawSubmissionAction::class)->execute($submission);

        $this->editing = true;
        $this->fillFrom($this->submission());
        $this->dispatch('submission-changed');
    }

    private function register(string $status): void
    {
        $submission = $this->submission();

        if ($submission === null) {
            $this->authorize('create', [Submission::class, $this->evidence]);
        } else {
            $this->authorize('update', $submission);
        }

        $this->validateForm();

        app(RegisterSubmissionAction::class)->execute($this->evidence, auth()->user(), [
            'text_content' => $this->textContent !== '' ? $this->textContent : null,
            'status' => $status,
            'require_content' => true,
            'attachments' => $this->attachmentsPayload(),
        ]);
    }

    private function validateForm(): void
    {
        $this->validate([
            'textContent' => 'nullable|string|max:2000',
            'newPhotos' => 'array',
            'newPhotos.*' => 'image|max:'.self::MAX_PHOTO_KB,
            'newDocuments' => 'array',
            'newDocuments.*' => ['mimes:pdf,docx,xlsx,pptx', new ValidDocumentUpload(), 'max:'.self::MAX_DOCUMENT_KB],
            'newLinks' => 'array',
            'newLinks.*.url' => 'url:http,https|max:2000',
        ]);
    }

    private function attachmentsPayload(): array
    {
        return [
            ...array_map(fn (array $a): array => ['type' => $a['type'], 'existing_id' => $a['id']], $this->keptExisting),
            ...array_map(fn ($photo): array => ['type' => 'photo', 'file' => $photo], $this->newPhotos),
            ...array_map(fn ($document): array => ['type' => 'document', 'file' => $document], $this->newDocuments),
            ...array_map(fn (array $link): array => ['type' => 'link', 'url' => $link['url']], $this->newLinks),
        ];
    }

    private function fillFrom(Submission $submission): void
    {
        $this->resetForm();
        $this->textContent = $submission->text_content ?? '';
        $this->keptExisting = $submission->attachments->map(fn ($attachment): array => [
            'id' => $attachment->id,
            'uuid' => $attachment->uuid,
            'type' => $attachment->type,
            'url' => $attachment->url,
            'file_path' => $attachment->file_path,
            'original_filename' => $attachment->original_filename,
            'is_youtube' => $attachment->is_youtube,
        ])->all();
    }

    private function resetForm(): void
    {
        $this->textContent = '';
        $this->newPhotos = [];
        $this->newDocuments = [];
        $this->newLinks = [];
        $this->linkInput = '';
        $this->linkKind = '';
        $this->keptExisting = [];
    }

    /**
     * Filas de "Lo que vas a entregar" (o de lo ya entregado).
     *
     * @return array<int, array{name: string, type: string, view: ?string, remove: string}>
     */
    private function formRows(): array
    {
        $rows = [];

        foreach ($this->keptExisting as $existing) {
            $isLink = $existing['type'] === 'link';
            $rows[] = [
                'name' => $isLink ? $existing['url'] : ($existing['original_filename'] ?? self::ATTACHMENT_LABELS[$existing['type']]),
                'type' => $isLink ? ($existing['is_youtube'] ? 'Video' : 'Link') : self::ATTACHMENT_LABELS[$existing['type']],
                'view' => $isLink ? $existing['url'] : route('submissions.attachments.show', $existing['uuid']),
                'remove' => "removeExisting({$existing['id']})",
            ];
        }

        foreach (['newPhotos' => ['Foto', 'removeNewPhoto'], 'newDocuments' => ['Archivo', 'removeNewDocument']] as $property => [$type, $method]) {
            foreach ($this->{$property} as $index => $file) {
                $rows[] = ['name' => $file->getClientOriginalName(), 'type' => $type, 'view' => null, 'remove' => "{$method}({$index})"];
            }
        }

        foreach ($this->newLinks as $index => $link) {
            $rows[] = ['name' => $link['url'], 'type' => $link['is_youtube'] ? 'Video' : 'Link', 'view' => $link['url'], 'remove' => "removeNewLink({$index})"];
        }

        return $rows;
    }

    /** "1 texto, 2 archivos y 1 link". */
    private function summaryOf(bool $hasText, array $types): string
    {
        $counts = array_count_values($types);
        $parts = $hasText ? ['1 texto'] : [];

        foreach (['Archivo' => 'archivo', 'Foto' => 'foto', 'Video' => 'video', 'Link' => 'link'] as $type => $word) {
            if ($n = $counts[$type] ?? 0) {
                $parts[] = $n.' '.$word.($n === 1 ? '' : 's');
            }
        }

        $last = array_pop($parts);

        return $parts === [] ? (string) $last : implode(', ', $parts).' y '.$last;
    }

    public function render()
    {
        $submission = $this->submission();
        $dueDate = StudentPhaseSchedule::query()
            ->where('student_id', auth()->id())
            ->where('phase_id', $this->evidence->phase_id)
            ->first()
            ?->end_date;

        $rows = $this->editing ? $this->formRows() : [];
        $deliveredTypes = $submission?->attachments->map(fn ($a): string => $a->type === 'link'
            ? ($a->is_youtube ? 'Video' : 'Link')
            : self::ATTACHMENT_LABELS[$a->type])->all() ?? [];

        return view('livewire.student.evidence-show', [
            'submission' => $submission,
            'evidenceState' => $this->evidenceState(),
            'resultsByCriterion' => $this->resultsByCriterion(),
            'dueDate' => $dueDate,
            'rows' => $rows,
            'canWithdraw' => $submission !== null && app(WithdrawSubmissionAction::class)->allows($submission),
            'formSummary' => $this->confirming ? $this->summaryOf(trim($this->textContent) !== '', array_column($rows, 'type')) : '',
            'deliveredSummary' => $this->justDelivered ? $this->summaryOf(filled($submission?->text_content), $deliveredTypes) : '',
        ]);
    }
}
