<?php

declare(strict_types=1);

namespace App\Modules\Project\Concerns;

use App\Modules\Assessment\Models\Rubric;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Phase;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\Resource;
use App\Modules\Project\Support\ProjectGuides;
use App\Modules\Project\Support\ProjectStructure;
use App\Modules\Project\Support\ProjectTypes;
use App\Modules\Shared\Actions\CompressUploadedImageAction;
use App\Modules\Shared\Support\SchoolClock;
use App\Rules\ValidDocumentUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Reglas y escritura del formulario de proyecto del portal. Las claves de los
 * errores son las propiedades del formulario.
 */
trait SavesProjectFromForm
{
    public const MAX_ACTIVITIES = 10;

    public const MAX_MATERIALS = 8;

    /** Archivos escritos en esta llamada: se borran si la transacción falla. */
    private array $written = [];

    private function validateForm(array $data, ?Project $project): void
    {
        $creating = $project === null;
        $today = SchoolClock::today()->toDateString();
        $currentRubric = $project?->rubric_id;

        $validator = Validator::make($data, [
            'type' => ['required', Rule::in(ProjectTypes::keys())],
            'title' => ['required', 'string', 'max:150'],
            'fieldId' => ['required', 'exists:thinking_fields,id'],
            'question' => ['required', 'string', 'max:1000'],
            'cycleId' => ['required', 'exists:cycles,id'],
            'gradeId' => ['required', Rule::exists('school_grades', 'id')->where('cycle_id', $data['cycleId'] ?? 0)],
            'startsOn' => ['required', 'date_format:Y-m-d'],
            'closesOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:startsOn', ...($creating ? ['after_or_equal:'.$today] : [])],
            'rubricId' => ['required', function (string $attribute, mixed $value, \Closure $fail) use ($currentRubric): void {
                if ((int) $value !== $currentRubric && ! Rubric::query()->whereKey($value)->exists()) {
                    $fail('Elige una rúbrica de la lista.');
                }
            }],
            'activities' => ['required', 'array', 'min:1', 'max:'.self::MAX_ACTIVITIES],
            'activities.*.text' => ['required', 'string', 'max:500'],
            'activities.*.due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:startsOn', 'before_or_equal:closesOn'],
            'activities.*.formats' => ['required', 'array', 'min:1'],
            'activities.*.formats.*' => [Rule::in(array_keys(ExpectedEvidence::FORMATS))],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'newFiles' => ['array'],
            'newFiles.*' => ['file', function (string $attribute, mixed $file, \Closure $fail): void {
                $rules = str_starts_with((string) $file->getMimeType(), 'image/')
                    ? ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192']
                    : ['mimes:pdf,docx,xlsx,pptx', new ValidDocumentUpload(), 'max:10240'];

                $check = Validator::make(['file' => $file], ['file' => $rules], [], ['file' => 'archivo']);

                if ($check->fails()) {
                    $fail($check->errors()->first());
                }
            }],
            'links' => ['array'],
            'links.*' => ['url:http,https', 'max:2000'],
        ], [
            'activities.*.text.required' => 'Escribe qué debe hacer el estudiante.',
            'activities.*.due_date.required' => 'Elige la fecha de entrega.',
            'activities.*.due_date.after_or_equal' => 'No puede ser antes del inicio.',
            'activities.*.due_date.before_or_equal' => 'No puede ser después del cierre.',
            'activities.*.formats.required' => 'Marca al menos un formato.',
            'closesOn.after_or_equal' => 'Revisa la fecha: es anterior al inicio o a hoy.',
        ], [
            'type' => 'tipo de proyecto', 'title' => 'nombre', 'fieldId' => 'campo de pensamiento', 'question' => 'pregunta o descripción',
            'cycleId' => 'ciclo', 'gradeId' => 'grado', 'startsOn' => 'fecha de inicio', 'closesOn' => 'fecha de cierre',
            'rubricId' => 'rúbrica', 'activities' => 'actividades', 'cover' => 'imagen', 'links.*' => 'link',
        ]);

        $validator->after(function ($validator) use ($data, $project): void {
            $structure = $data['structure'] ?? '';
            $type = $data['type'] ?? '';

            if ($project === null ? ! ProjectStructure::allows($type, $structure) : ! ProjectStructure::allows($type, $project->structure)) {
                $validator->errors()->add('type', 'Este tipo no admite esa organización de actividades.');
            }

            if (($project?->structure ?? $structure) === 'fases') {
                foreach ($data['activities'] ?? [] as $i => $activity) {
                    if (! array_key_exists((int) ($activity['phase'] ?? 0), Phase::INSTITUTIONAL_NAMES)) {
                        $validator->errors()->add("activities.{$i}.phase", 'Elige la fase.');
                    }
                }
            }

            $guide = $data['guideId'] ?? null;

            if ($guide && (int) $guide !== $project?->guide_item_id
                && ! ProjectGuides::options($type, Cycle::find($data['cycleId'] ?? null))->contains('id', (int) $guide)) {
                $validator->errors()->add('guideId', 'Elige un PDF de la lista.');
            }

            $kept = $project === null ? 0 : $project->materials()->whereNotIn('id', $data['removedMaterials'] ?? [])->count();

            if ($kept + count($data['newFiles'] ?? []) + count($data['links'] ?? []) > self::MAX_MATERIALS) {
                $validator->errors()->add('newFiles', 'Hasta '.self::MAX_MATERIALS.' materiales.');
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    /** Columnas de projects que salen del formulario. */
    private function projectAttributes(array $data): array
    {
        $start = Carbon::parse($data['startsOn']);

        return [
            'type' => $data['type'],
            'title' => trim($data['title']),
            'guiding_question' => trim($data['question']),
            'cycle_id' => (int) $data['cycleId'],
            'school_grade_id' => (int) $data['gradeId'],
            'starts_on' => $data['startsOn'],
            'closes_on' => $data['closesOn'],
            'rubric_id' => (int) $data['rubricId'],
            'guide_item_id' => ($data['guideId'] ?? null) ?: null,
            'year' => $start->year,
            'semester' => $start->month <= 6 ? 1 : 2,
        ];
    }

    private function evidenceAttributes(array $activity, int $rubricId): array
    {
        $formats = array_values(array_intersect(array_keys(ExpectedEvidence::FORMATS), $activity['formats']));

        return [
            'type' => $formats === ['texto'] ? 'texto' : 'archivo',
            'description' => trim($activity['text']),
            'is_required' => true,
            'accepted_formats' => $formats,
            'due_date' => $activity['due_date'],
            'rubric_id' => $rubricId,
        ];
    }

    private function phaseName(array $activity): string
    {
        return Str::limit(trim($activity['text']), 117);
    }

    /** Portada y materiales nuevos; devuelve los archivos que se reemplazaron. */
    private function saveFiles(Project $project, array $data): array
    {
        $replaced = [];
        $cover = $data['cover'] ?? null;

        if ($cover !== null || ($data['removeCover'] ?? false)) {
            if ($project->cover_path !== null) {
                $replaced[] = [$project->cover_disk, $project->cover_path];
            }

            $path = $cover === null ? null : $this->storePhoto($cover, 'project-covers');
            $project->update(['cover_disk' => $path === null ? null : 'local', 'cover_path' => $path]);
        }

        foreach ($project->materials()->whereIn('id', $data['removedMaterials'] ?? [])->get() as $material) {
            if ($material->hasFile()) {
                $replaced[] = [$material->file_disk, $material->file_path];
            }

            $material->delete();
        }

        foreach ($data['newFiles'] ?? [] as $file) {
            $isPhoto = str_starts_with((string) $file->getMimeType(), 'image/');
            $name = mb_substr($file->getClientOriginalName(), -191);
            $mime = $isPhoto ? 'image/jpeg' : $file->getMimeType();
            $path = $isPhoto ? $this->storePhoto($file, 'project-materials') : $this->storeDocument($file);

            Resource::create([
                'project_id' => $project->id,
                'title' => $name,
                'type' => $isPhoto ? 'foto' : 'documento',
                'file_disk' => 'local',
                'file_path' => $path,
                'original_filename' => $name,
                'mime_type' => $mime,
            ]);
        }

        foreach ($data['links'] ?? [] as $url) {
            $youtube = str_contains($url, 'youtube.com') || str_contains($url, 'youtu.be');

            Resource::create([
                'project_id' => $project->id,
                'title' => Str::limit((string) parse_url($url, PHP_URL_HOST), 150, ''),
                'type' => $youtube ? 'video' : 'enlace',
                'url_or_path' => $url,
            ]);
        }

        return $replaced;
    }

    private function storePhoto(UploadedFile $file, string $directory): string
    {
        $source = $file->store($directory.'/tmp', 'local');
        $this->written[] = $source;
        $path = $directory.'/'.Str::uuid().'.jpg';
        app(CompressUploadedImageAction::class)->execute('local', $source, $path);
        $this->written[] = $path;

        return $path;
    }

    private function storeDocument(UploadedFile $file): string
    {
        $path = $file->store('project-materials', 'local');
        $this->written[] = $path;

        return $path;
    }

    private function discardWritten(): void
    {
        Storage::disk('local')->delete($this->written);
    }

    /** @param array<int, array{0: string, 1: string}> $files */
    private function deleteReplaced(array $files): void
    {
        foreach ($files as [$disk, $path]) {
            Storage::disk($disk)->delete($path);
        }
    }
}
