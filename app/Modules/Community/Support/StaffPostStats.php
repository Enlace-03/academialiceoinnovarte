<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Modules\Community\Models\StaffPost;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/** Asistencia y lectura sobre los destinatarios activos de hoy. Los nombres, solo para directivos. */
final class StaffPostStats
{
    /**
     * @param  Collection<int, StaffPost>  $posts
     * @return array<int, array<string, Collection<int, string>>> id de publicación => grupo => nombres
     */
    public static function for(Collection $posts): array
    {
        (new EloquentCollection($posts->all()))->loadMissing('receipts');

        return $posts->mapWithKeys(function (StaffPost $post): array {
            // Los directivos solo se cuentan cuando es para ellos.
            $people = StaffPostAudience::recipients($post, false)->whereKeyNot($post->created_by_user_id)->orderBy('name')->pluck('name', 'id');
            $receipts = $post->receipts->keyBy('user_id');
            $group = fn (callable $test): Collection => $people
                ->filter(fn (string $name, int $id): bool => $test($receipts->get($id)))
                ->values();

            return [$post->id => $post->isMeeting()
                ? [
                    'Asistirán' => $group(fn ($r) => $r?->attendance === 'yes'),
                    'No asistirán' => $group(fn ($r) => $r?->attendance === 'no'),
                    'Sin responder' => $group(fn ($r) => $r?->attendance === null),
                ]
                : [
                    'Leído' => $group(fn ($r) => $r?->read_at !== null),
                    'Sin leer' => $group(fn ($r) => $r?->read_at === null),
                ]];
        })->all();
    }
}
