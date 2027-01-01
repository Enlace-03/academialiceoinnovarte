<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Symfony\Component\HttpFoundation\File\File;

/**
 * mp3 o m4a por su contenido: fileinfo confunde algunos mp3 con
 * application/octet-stream y m4a con video, así que 'mimes' no basta.
 */
class ValidAudioUpload implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof File || ! is_string($path = $value->getRealPath()) || $path === '') {
            $fail('Archivo inválido.');

            return;
        }

        if (self::extensionFor($path) === null) {
            $fail('El archivo no es un audio válido (MP3 o M4A).');
        }
    }

    /** 'mp3', 'm4a' o null. */
    public static function extensionFor(string $path): ?string
    {
        $head = (string) file_get_contents($path, false, null, 0, 12);

        if (str_starts_with($head, 'ID3') || (strlen($head) > 1 && $head[0] === "\xFF" && (ord($head[1]) & 0xE0) === 0xE0)) {
            return 'mp3';
        }

        if (substr($head, 4, 4) === 'ftyp' && in_array(substr($head, 8, 4), ['M4A ', 'mp42', 'isom'], true)) {
            return 'm4a';
        }

        return null;
    }
}
