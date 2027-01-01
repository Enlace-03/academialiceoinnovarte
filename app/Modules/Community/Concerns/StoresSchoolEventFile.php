<?php

declare(strict_types=1);

namespace App\Modules\Community\Concerns;

use App\Modules\Shared\Actions\CompressUploadedImageAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Un archivo por evento, en el disco privado. Las fotos se comprimen a JPG;
 * los documentos conservan su nombre original para la descarga.
 */
trait StoresSchoolEventFile
{
    /** @return array{file_type: string, file_disk: string, file_path: string, original_filename: string} */
    private function storeFile(UploadedFile $file): array
    {
        $isPhoto = str_starts_with((string) $file->getMimeType(), 'image/');
        $name = mb_substr($file->getClientOriginalName(), -191);

        if ($isPhoto) {
            $source = $file->store('school-events/tmp', 'local');
            $path = 'school-events/'.Str::uuid().'.jpg';
            app(CompressUploadedImageAction::class)->execute('local', $source, $path);
        } else {
            $path = $file->store('school-events', 'local');
        }

        return ['file_type' => $isPhoto ? 'photo' : 'document', 'file_disk' => 'local', 'file_path' => $path, 'original_filename' => $name];
    }

    /** Valores de columnas para un evento nuevo o editado, sin el archivo. */
    private function attributes(array $data): array
    {
        $start = $data['start_date'];

        return [
            'title' => trim($data['title']),
            'type' => $data['type'],
            'start_date' => $start,
            'end_date' => ($data['end_date'] ?? null) ?: $start,
            'start_time' => ($data['start_time'] ?? null) ?: null,
            'end_time' => ($data['end_time'] ?? null) ?: null,
            'place' => ($data['place'] ?? null) ?: null,
            'description' => ($data['description'] ?? null) ?: null,
            'for_teachers' => (bool) ($data['for_teachers'] ?? false),
            'for_families' => (bool) ($data['for_families'] ?? false),
            'for_students' => (bool) ($data['for_students'] ?? false),
            'link_url' => ($data['link_url'] ?? null) ?: null,
        ];
    }

    /** Sin familias ni estudiantes, los grados no aplican. */
    private function gradeIds(array $data): array
    {
        return ($data['for_families'] ?? false) || ($data['for_students'] ?? false) ? array_values($data['grade_ids'] ?? []) : [];
    }
}
