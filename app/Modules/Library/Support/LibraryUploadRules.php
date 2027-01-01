<?php

declare(strict_types=1);

namespace App\Modules\Library\Support;

use App\Rules\ValidAudioUpload;
use App\Rules\ValidDocumentUpload;
use App\Modules\Shared\Support\YoutubeUrlDetector;
use Closure;

/** Reglas de archivo y dirección según el tipo de recurso. */
final class LibraryUploadRules
{
    public static function file(string $type, bool $isStudent, bool $official = false): array
    {
        $limits = config('library.limits');

        if ($official) {
            return ['file', 'mimes:pdf', new ValidDocumentUpload(), 'max:'.$limits['official_kb']];
        }

        return match ($type) {
            'documento' => ['file', 'mimes:pdf,docx,xlsx,pptx', new ValidDocumentUpload(), 'max:'.$limits['document_kb'][$isStudent ? 'student' : 'staff']],
            'imagen' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$limits['image_kb']],
            'cancion' => ['file', new ValidAudioUpload(), 'max:'.$limits['audio_kb']],
            default => ['prohibited'],
        };
    }

    public static function url(string $type): array
    {
        $rules = ['url:http,https', 'max:2000'];

        if ($type === 'video') {
            $rules[] = function (string $attribute, mixed $value, Closure $fail): void {
                if (! YoutubeUrlDetector::detect((string) $value)['isYoutube']) {
                    $fail('Pega la dirección de un video de YouTube.');
                }
            };
        }

        return $rules;
    }

    public static function usesFile(string $type): bool
    {
        return in_array($type, ['documento', 'imagen', 'cancion'], true);
    }

    public static function messages(string $field = 'upload', string $urlField = 'url'): array
    {
        return [
            "{$field}.required" => 'Elige un archivo.',
            "{$field}.mimes" => 'Ese tipo de archivo no se admite.',
            "{$field}.image" => 'Sube una imagen JPG, PNG o WEBP.',
            "{$field}.max" => 'El archivo es demasiado grande.',
            "{$urlField}.required" => 'Escribe la dirección.',
            "{$urlField}.url" => 'La dirección debe empezar por http:// o https://.',
            "{$urlField}.max" => 'La dirección es demasiado larga.',
        ];
    }
}
