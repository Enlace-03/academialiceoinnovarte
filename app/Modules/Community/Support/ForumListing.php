<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Models\User;
use App\Modules\Community\Models\ForumThread;
use Illuminate\Database\Eloquent\Builder;

/** Las consultas de cada filtro de Foros y Mesas, para la lista y la columna lateral. */
final class ForumListing
{
    /** @return array<string, string> filtro => texto */
    public static function filters(User $user, bool $tables): array
    {
        if ($tables) {
            return ['abiertas' => 'Abiertas', 'cerradas' => 'Cerradas'];
        }

        return match (true) {
            $user->hasRole('student') => ['todos' => 'Todos', 'participo' => 'En los que participo', 'cerrados' => 'Cerrados'],
            $user->checkPermissionTo('staff_posts.manage') => ['todo' => 'Todo', 'publicaciones' => 'Publicaciones', 'reuniones' => 'Reuniones', 'avisos' => 'Avisos', 'cerrados' => 'Cerrados', 'estudiantes' => 'De estudiantes'],
            default => ['mios' => 'Mis foros', 'directivos' => 'De directivos', 'cerrados' => 'Cerrados'],
        };
    }

    public static function normalize(User $user, bool $tables, string $filter): string
    {
        $filters = array_keys(self::filters($user, $tables));

        return in_array($filter, $filters, true) ? $filter : $filters[0];
    }

    public static function query(User $user, bool $tables, string $filter): Builder
    {
        $query = ForumThread::query()
            ->visibleTo($user)
            ->where('forum_threads.is_hidden', false);

        if ($tables) {
            $query->where('kind', ForumKinds::TABLE);
            $filter === 'cerradas' ? $query->closed() : $query->open();
        } elseif ($user->hasRole('student')) {
            $query->where('kind', '!=', ForumKinds::TABLE);

            match ($filter) {
                'cerrados' => $query->closed(),
                'participo' => $query->whereHas('posts', fn (Builder $p) => $p->where('user_id', $user->id)),
                default => $query->open(),
            };
        } elseif ($user->checkPermissionTo('staff_posts.manage') && $filter === 'estudiantes') {
            // Supervisión: foros y mesas, abiertos y cerrados.
        } else {
            $query->where('kind', '!=', ForumKinds::TABLE)
                ->where(fn (Builder $mine) => $mine->where('forum_threads.created_by', $user->id)
                    ->orWhereHas('project', fn (Builder $p) => $p->where('created_by_user_id', $user->id)));

            $filter === 'cerrados' ? $query->closed() : $query->open();
        }

        return $query;
    }

    /** Primero los que cierran antes y luego los de actividad más reciente. */
    public static function ordered(Builder $query): Builder
    {
        return $query
            ->withCount(['posts' => fn (Builder $p) => $p->where('is_hidden', false)])
            ->withMax('posts', 'created_at')
            ->with(['project:id,title,school_grade_id,cycle_id,created_by_user_id', 'schoolGrade', 'cycle', 'creator:id,name', 'attachments'])
            ->orderByRaw('closes_on is null')
            ->orderBy('closes_on')
            ->orderByDesc('posts_max_created_at')
            ->orderByDesc('forum_threads.id');
    }

    /** "Grado 1", "Ciclo Contextual" o "Toda la comunidad". */
    public static function audienceLabel(ForumThread $thread): string
    {
        if ($thread->kind === ForumKinds::PROJECT) {
            return (string) $thread->project?->title;
        }

        return $thread->schoolGrade?->name
            ?? ($thread->cycle ? 'Ciclo '.$thread->cycle->name : ($thread->isTable() ? 'Toda la comunidad' : 'Todos los ciclos'));
    }
}
