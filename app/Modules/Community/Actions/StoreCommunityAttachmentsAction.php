<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Modules\Community\Models\CommunityAttachment;
use App\Modules\Shared\Actions\CompressUploadedImageAction;
use App\Modules\Shared\Support\YoutubeUrlDetector;
use App\Rules\ValidDocumentUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Guarda portadas, fotos, documentos y links de un foro, una respuesta o una
 * publicación. Se llama dentro de una transacción: quien llama borra con
 * discard() lo que haya quedado en disco si algo falla después.
 *
 * Cada elemento es ['type' => 'cover'|'photo'|'document', 'file' => UploadedFile]
 * o ['type' => 'link', 'url' => string].
 */
final class StoreCommunityAttachmentsAction
{
    public const MAX_PHOTO_KB = 8192;

    public const MAX_DOCUMENT_KB = 10240;

    private const DIRECTORY = 'community';

    /** @var array<int, string> Archivos escritos por esta instancia. */
    private array $written = [];

    /** @param  array<int, array{type: string, file?: \Illuminate\Http\UploadedFile, url?: string}>  $items */
    public function execute(Model $owner, array $items, int $firstOrder = 0): void
    {
        $this->validate($items);

        foreach (array_values($items) as $index => $item) {
            $attributes = [
                'attachable_type' => $owner->getMorphClass(),
                'attachable_id' => $owner->getKey(),
                'type' => $item['type'],
                'order' => $firstOrder + $index,
            ];

            if ($item['type'] === 'link') {
                $url = trim($item['url']);
                $youtube = YoutubeUrlDetector::detect($url)['isYoutube'];
                // En un link de YouTube, original_filename guarda el título del video.
                $title = $youtube ? app(FetchYoutubeTitleAction::class)->execute($url) : null;

                CommunityAttachment::create($attributes + ['url' => $url, 'is_youtube' => $youtube, 'original_filename' => $title]);

                continue;
            }

            $file = $item['file'];
            $name = mb_substr($file->getClientOriginalName(), -191);

            if ($item['type'] === 'document') {
                $path = $file->store(self::DIRECTORY, 'local');
            } else {
                $source = $file->store(self::DIRECTORY.'/tmp', 'local');
                $this->written[] = $source;
                $path = self::DIRECTORY.'/'.Str::uuid().'.jpg';
                app(CompressUploadedImageAction::class)->execute('local', $source, $path);
            }

            $this->written[] = $path;

            CommunityAttachment::create($attributes + ['file_disk' => 'local', 'file_path' => $path, 'original_filename' => $name]);
        }
    }

    /** Borra del disco lo que se escribió: para cuando la transacción falla. */
    public function discard(): void
    {
        foreach ($this->written as $path) {
            Storage::disk('local')->delete($path);
        }

        $this->written = [];
    }

    /** Corre el bloque y, si falla, no deja archivos sueltos. */
    public function within(callable $callback): mixed
    {
        try {
            return $callback($this);
        } catch (Throwable $e) {
            $this->discard();

            throw $e;
        }
    }

    private function validate(array $items): void
    {
        foreach ($items as $item) {
            if ($item['type'] === 'link') {
                $url = trim((string) ($item['url'] ?? ''));
                $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

                if (! in_array($scheme, ['http', 'https'], true) || filter_var($url, FILTER_VALIDATE_URL) === false || mb_strlen($url) > 2000) {
                    throw ValidationException::withMessages(['links' => 'Pega un enlace que empiece por http o https.']);
                }

                continue;
            }

            $isDocument = $item['type'] === 'document';
            $rules = $isDocument
                ? ['required', 'file', 'max:'.self::MAX_DOCUMENT_KB, 'mimes:pdf,docx,xlsx,pptx', new ValidDocumentUpload()]
                : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_PHOTO_KB];

            $validator = Validator::make(['archivo' => $item['file'] ?? null], ['archivo' => $rules], [
                'archivo.image' => 'La foto debe ser JPG, PNG o WebP.',
                'archivo.mimes' => $isDocument ? 'Solo PDF, Word, Excel o PowerPoint.' : 'La foto debe ser JPG, PNG o WebP.',
                'archivo.max' => $isDocument ? 'El documento no puede pesar más de 10 MB.' : 'La foto no puede pesar más de 8 MB.',
            ]);

            if ($validator->fails()) {
                throw ValidationException::withMessages(['files' => $validator->errors()->first('archivo')]);
            }
        }
    }
}
