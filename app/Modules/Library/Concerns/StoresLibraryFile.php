<?php

declare(strict_types=1);

namespace App\Modules\Library\Concerns;

use App\Modules\Library\Models\LibraryItem;
use App\Modules\Shared\Actions\CompressUploadedImageAction;
use App\Rules\ValidAudioUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Archivos de la biblioteca en el disco privado. Las imágenes se comprimen a JPG;
 * el tope total se comprueba con el peso ya guardado.
 */
trait StoresLibraryFile
{
    /** @return array{file_disk: string, file_path: string, original_filename: string, mime_type: string, file_size: int} */
    private function storeFile(string $type, UploadedFile $file, int $replacedSize = 0): array
    {
        $disk = Storage::disk('local');
        $name = mb_substr($file->getClientOriginalName(), -191);

        if ($type === 'imagen') {
            $source = $file->store('library/tmp', 'local');
            $path = 'library/'.Str::uuid().'.jpg';
            app(CompressUploadedImageAction::class)->execute('local', $source, $path);
            $mime = 'image/jpeg';
        } else {
            [$extension, $mime] = $this->typeOf($type, $file);
            $path = $file->storeAs('library', Str::uuid().'.'.$extension, 'local');
        }

        $size = (int) $disk->size($path);
        $used = (int) LibraryItem::sum('file_size') - $replacedSize;

        if ($used + $size > config('library.limits.total_mb') * 1024 * 1024) {
            $disk->delete($path);

            throw ValidationException::withMessages([
                'upload' => 'La biblioteca está llena. Elimina recursos que ya no se usen o avisa a rectoría.',
            ]);
        }

        return ['file_disk' => 'local', 'file_path' => $path, 'original_filename' => $name, 'mime_type' => $mime, 'file_size' => $size];
    }

    /** Extensión y Content-Type según el contenido, nunca según el nombre del cliente. */
    private function typeOf(string $type, UploadedFile $file): array
    {
        if ($type === 'cancion') {
            $extension = ValidAudioUpload::extensionFor($file->getRealPath()) ?? 'mp3';

            return [$extension, $extension === 'mp3' ? 'audio/mpeg' : 'audio/mp4'];
        }

        $extension = $file->guessExtension() ?? 'bin';
        $mimes = [
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ];

        return [$extension, $mimes[$extension] ?? 'application/octet-stream'];
    }

    private function deleteFile(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }

    /** Columnas comunes de un formulario. */
    private function attributes(array $data): array
    {
        return [
            'title' => trim($data['title']),
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'performer' => trim((string) ($data['performer'] ?? '')) ?: null,
            'lyrics' => trim((string) ($data['lyrics'] ?? '')) ?: null,
            'url' => trim((string) ($data['url'] ?? '')) ?: null,
            'for_teachers' => (bool) ($data['for_teachers'] ?? false),
            'for_students' => (bool) ($data['for_students'] ?? false),
            'for_families' => (bool) ($data['for_families'] ?? false),
        ];
    }

    /** Secciones que puede elegir quien sube un recurso no oficial. */
    private function personalSection(?string $section): string
    {
        return in_array($section, ['general', 'abp', 'taller', 'catedra'], true) ? $section : 'general';
    }

    /** Si guardar la fila falla, el archivo nuevo no queda suelto. */
    private function savingFile(array $stored, \Closure $save): mixed
    {
        try {
            return $save();
        } catch (\Throwable $e) {
            $this->deleteFile($stored['file_path'] ?? null);

            throw $e;
        }
    }
}
