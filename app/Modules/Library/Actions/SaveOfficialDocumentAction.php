<?php

declare(strict_types=1);

namespace App\Modules\Library\Actions;

use App\Models\User;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Library\Concerns\StoresLibraryFile;
use App\Modules\Library\Events\LibraryItemCreated;
use App\Modules\Library\Events\LibraryItemUpdated;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibrarySlots;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * PDF oficial. Si el espacio ya está ocupado (o se pasa $replace) el archivo se
 * reemplaza en la misma fila, así el enlace no cambia.
 */
final class SaveOfficialDocumentAction
{
    use StoresLibraryFile;

    public function execute(User $actor, ?string $slot, array $data, UploadedFile $file, ?LibraryItem $replace = null): LibraryItem
    {
        $section = $slot !== null ? LibrarySlots::sectionOf($slot) : ($replace?->section ?? $data['section'] ?? null);

        if ($section === null || ($slot === null && $replace === null && ! in_array($section, ['institucional', 'pedagogico'], true))) {
            throw new InvalidArgumentException('Espacio o sección no válidos.');
        }

        $item = $replace ?? ($slot !== null ? LibraryItem::where('slot', $slot)->first() : null);
        $stored = $this->storeFile('documento', $file, $item?->file_size ?? 0);
        $previous = $item?->file_path;

        $item = $this->savingFile($stored, function () use ($item, $actor, $slot, $section, $data, $stored): LibraryItem {
            $values = $stored + $this->changes($data);

            if ($item !== null) {
                $item->update($values);

                return $item;
            }

            return LibraryItem::create($values + [
                'type' => 'documento',
                'section' => $section,
                'slot' => $slot,
                'topic' => $data['topic'] ?? null,
                'cycle_id' => $data['cycle_id'] ?? null,
                'school_year' => $data['school_year'] ?? null,
                'title' => $this->titleFor($slot, $section, $data),
                'description' => trim((string) ($data['description'] ?? '')) ?: config("library.slots.{$slot}.description"),
                'created_by_user_id' => $actor->id,
                'author_kind' => 'institucion',
                'status' => LibraryItem::PUBLISHED,
            ] + ($section === 'meta' ? ['for_teachers' => true, 'for_students' => false, 'for_families' => false] : $this->audience($data, $section)));
        });

        if ($previous !== null) {
            $this->deleteFile($previous);
            LibraryItemUpdated::dispatch($item, $actor);
        } else {
            LibraryItemCreated::dispatch($item, $actor);
        }

        return $item;
    }

    /** Al reemplazar se conserva lo que no venga. */
    private function changes(array $data): array
    {
        $changes = [];

        foreach (['title', 'description'] as $key) {
            if (filled($data[$key] ?? null)) {
                $changes[$key] = trim($data[$key]);
            }
        }

        foreach (['for_teachers', 'for_students', 'for_families'] as $key) {
            if (array_key_exists($key, $data)) {
                $changes[$key] = (bool) $data[$key];
            }
        }

        return $changes;
    }

    private function audience(array $data, string $section): array
    {
        $defaults = LibrarySlots::defaultAudience($section);

        return collect($defaults)->map(fn (bool $default, string $key): bool => (bool) ($data[$key] ?? $default))->all();
    }

    private function titleFor(?string $slot, string $section, array $data): string
    {
        if (filled($data['title'] ?? null)) {
            return trim($data['title']);
        }

        if ($section === 'meta') {
            $cycle = isset($data['cycle_id']) ? Cycle::find($data['cycle_id'])?->name : null;

            return config("library.topics.{$data['topic']}.name").' · '.($cycle ?? 'Todos los ciclos').' · '.$data['school_year'];
        }

        if ($slot !== null && config("library.slots.{$slot}.title") !== null) {
            return config("library.slots.{$slot}.title");
        }

        [$kind, $first, $second] = array_pad(explode(':', (string) $slot), 3, null);

        return match ($kind) {
            'abp' => "ABP {$second}",
            'taller' => "Taller {$second}",
            'catedra' => "Módulo {$first}",
            default => 'Documento',
        };
    }
}
