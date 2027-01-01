<?php

declare(strict_types=1);

namespace App\Modules\Project\Support;

use App\Modules\Project\Models\Phase;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\Resource;
use App\Modules\Shared\Support\YoutubeUrlDetector;
use Illuminate\Support\Collection;

/**
 * Guías y recursos de las fases como tarjetas (estudiante y acudiente). Los
 * recursos de una guía van aparte de la guía. Un enlace solo viaja si es http(s).
 */
final class ProjectResourceCards
{
    /** @param Collection<int, Phase> $phases con 'guides.resources' y 'resources' (sin guía) cargados */
    public static function from(Project $project, Collection $phases): Collection
    {
        $free = $project->structure === 'libre';

        return self::ofProject($project)->concat($phases->toBase()->flatMap(function (Phase $phase) use ($free): array {
            $guides = $phase->guides->toBase()->map(fn ($guide): array => [
                'key' => 'guia-'.$guide->id, 'type' => 'guide', 'name' => $guide->title,
                'meta' => $free ? 'Guía' : 'Guía · '.$phase->name, 'url' => null, 'file' => null, 'kind' => null, 'text' => $guide->content,
            ]);

            $resources = $phase->guides->toBase()->flatMap(fn ($guide) => $guide->resources->all())
                ->concat($phase->resources->all())
                ->map(fn (Resource $resource): array => self::card($resource, $free ? null : $phase->name));

            return $guides->concat($resources->all())->all();
        }))->values();
    }

    /** La guía de la institución y los materiales subidos al proyecto. */
    private static function ofProject(Project $project): Collection
    {
        $guide = $project->guideItem;
        $cards = $guide?->isPublished() && $guide->file_path !== null
            ? [['key' => 'guia-institucion', 'type' => 'pdf', 'name' => $guide->title, 'meta' => 'Guía de la institución', 'url' => route('library.file', $guide), 'file' => $guide->file_path, 'kind' => null, 'text' => null]]
            : [];

        return collect($cards)->concat($project->materials->map(fn (Resource $resource): array => self::card($resource, null)));
    }

    private static function card(Resource $resource, ?string $phaseName): array
    {
        return [
            'key' => 'recurso-'.$resource->id, 'type' => $resource->type, 'name' => $resource->title,
            'meta' => collect([$resource->typeLabel(), $phaseName])->filter()->implode(' · '),
            'url' => match (true) {
                $resource->hasFile() => route('projects.material', $resource),
                $resource->hasHttpUrl() => $resource->url_or_path,
                default => null,
            },
            'file' => $resource->hasFile() ? $resource->file_path : null,
            // Un enlace de YouTube se ve en la página; los demás enlaces salen del sitio.
            'kind' => ! $resource->hasFile() && $resource->hasHttpUrl() && YoutubeUrlDetector::detect($resource->url_or_path)['isYoutube'] ? 'youtube' : null,
            'text' => null,
        ];
    }
}
