<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

use App\Modules\Project\Models\Phase;
use App\Modules\Project\Models\Resource;
use Illuminate\Support\Collection;

/**
 * Guías y recursos de las fases como tarjetas (estudiante y acudiente). Los
 * recursos de una guía van aparte de la guía. Un enlace solo viaja si es http(s).
 */
final class ProjectResourceCards
{
    /** @param Collection<int, Phase> $phases con 'guides.resources' y 'resources' (sin guía) cargados */
    public static function from(Collection $phases): Collection
    {
        return $phases->toBase()->flatMap(function (Phase $phase): array {
            $guides = $phase->guides->toBase()->map(fn ($guide): array => [
                'key' => 'guia-'.$guide->id, 'type' => 'guide', 'name' => $guide->title,
                'meta' => 'Guía · '.$phase->name, 'url' => null, 'text' => $guide->content,
            ]);

            $resources = $phase->guides->toBase()->flatMap(fn ($guide) => $guide->resources->all())
                ->concat($phase->resources->all())
                ->map(fn ($resource): array => [
                    'key' => 'recurso-'.$resource->id, 'type' => $resource->type, 'name' => $resource->title,
                    'meta' => (Resource::TYPES[$resource->type] ?? $resource->type).' · '.$phase->name,
                    'url' => $resource->hasHttpUrl() ? $resource->url_or_path : null, 'text' => null,
                ]);

            return $guides->concat($resources->all())->all();
        })->values();
    }
}
