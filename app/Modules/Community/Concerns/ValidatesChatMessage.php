<?php

declare(strict_types=1);

namespace App\Modules\Community\Concerns;

use Illuminate\Validation\ValidationException;

/** Reglas comunes de un mensaje de chat: texto o adjuntos, 2000 caracteres, 4 archivos. */
trait ValidatesChatMessage
{
    /**
     * @param  array{content?: ?string, photos?: array, documents?: array}  $data
     * @return array{0: string, 1: array<int, array{type: string, file: mixed}>}
     */
    private function validatedMessage(array $data): array
    {
        $content = trim((string) ($data['content'] ?? ''));
        $files = [];

        foreach (['photos' => 'photo', 'documents' => 'document'] as $key => $type) {
            foreach ($data[$key] ?? [] as $file) {
                $files[] = ['type' => $type, 'file' => $file];
            }
        }

        if ($content === '' && $files === []) {
            throw ValidationException::withMessages(['content' => 'Escribe un mensaje o agrega un archivo.']);
        }

        if (mb_strlen($content) > 2000) {
            throw ValidationException::withMessages(['content' => 'Máximo 2000 caracteres.']);
        }

        if (count($files) > 4) {
            throw ValidationException::withMessages(['files' => 'Máximo 4 adjuntos.']);
        }

        return [$content, $files];
    }
}
