<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Institution\Models\SchoolGrade;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Para quién es una publicación de directivos. Única regla: la usan la Policy,
 * las listas, el calendario, los avisos y los correos. Se calcula al
 * consultar, así que un acudiente nuevo del grado ve lo ya publicado.
 */
final class StaffPostAudience
{
    public const OPTIONS = [
        'all' => 'Todos',
        'teachers' => 'Solo docentes',
        'directors' => 'Solo directivos',
        'some_teachers' => 'Docentes elegidos',
        'student_families' => 'Acudientes de un estudiante',
        'grade_families' => 'Acudientes de un grado o ciclo',
    ];

    private const DIRECTOR_ROLES = ['rector', 'coordinator'];

    public static function reachesFamilies(string $audience): bool
    {
        return in_array($audience, ['all', 'student_families', 'grade_families'], true);
    }

    public static function manages(User $user): bool
    {
        return $user->checkPermissionTo('staff_posts.manage');
    }

    /** ¿Va dirigida a esta persona? (Quien la administra la ve aunque no.) */
    public static function includes(User $user, StaffPost $post): bool
    {
        return $user->is_active
            && self::forUser(StaffPost::withTrashed()->whereKey($post->id), $user)->exists();
    }

    /** Solo lo dirigido a esta persona, aunque además administre publicaciones. */
    public static function addressedTo(Builder $query, User $user): void
    {
        $user->is_active ? self::forUser($query, $user) : $query->whereRaw('1 = 0');
    }

    /** Lo que la persona puede ver en listas. Misma regla que StaffPostPolicy::view(). */
    public static function scope(Builder $query, User $user): void
    {
        if (self::manages($user)) {
            return;
        }

        if (! $user->is_active) {
            $query->whereRaw('1 = 0');

            return;
        }

        self::forUser($query, $user);
    }

    private static function forUser(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $any) use ($user): void {
            $any->whereRaw('1 = 0');

            if ($user->hasRole('teacher')) {
                $any->orWhereIn('audience', ['all', 'teachers'])
                    ->orWhere(fn (Builder $q) => $q->where('audience', 'some_teachers')
                        ->whereHas('targets', fn (Builder $t) => $t->where('user_id', $user->id)));
            }

            if ($user->hasAnyRole(self::DIRECTOR_ROLES)) {
                $any->orWhereIn('audience', ['all', 'directors']);
            }

            if ($user->hasRole('parent')) {
                $children = $user->children()->active()->get();
                $ids = $children->pluck('id')->all();
                $grades = $children->pluck('school_grade_id')->filter()->all();

                $any->orWhere('audience', 'all')
                    ->orWhere(fn (Builder $q) => $q->where('audience', 'student_families')
                        ->whereHas('targets', fn (Builder $t) => $t->whereIn('user_id', $ids)))
                    ->orWhere(fn (Builder $q) => $q->where('audience', 'grade_families')
                        ->whereHas('targets', fn (Builder $t) => $t->whereIn('school_grade_id', $grades)));
            }
        });
    }

    /**
     * Usuarios activos a los que va dirigida. $targets: ids de personas o de
     * grados, según la audiencia. Sin $directors, solo quienes se cuentan.
     */
    public static function users(string $audience, array $targets = [], bool $directors = true): Builder
    {
        $role = fn (Builder $q, array $names) => $q->whereHas('roles', fn (Builder $r) => $r->whereIn('name', $names));
        // En un hijo (users contra users) la columna va sin tabla o con whereKey:
        // 'users.id' apuntaría al acudiente.
        $parentsOf = fn (Builder $q, Closure $which) => $role($q, ['parent'])
            ->whereHas('children', fn (Builder $c) => $which($c->active()));

        return User::query()->where('is_active', true)->where(function (Builder $any) use ($audience, $targets, $directors, $role, $parentsOf): void {
            $any->whereRaw('1 = 0');

            match ($audience) {
                'all' => $any->orWhere(fn (Builder $q) => $role($q, ['teacher', 'parent', ...($directors ? self::DIRECTOR_ROLES : [])])),
                'teachers' => $any->orWhere(fn (Builder $q) => $role($q, ['teacher'])),
                'directors' => $any->orWhere(fn (Builder $q) => $role($q, self::DIRECTOR_ROLES)),
                'some_teachers' => $any->orWhere(fn (Builder $q) => $role($q, ['teacher'])->whereIn('users.id', $targets)),
                'student_families' => $any->orWhere(fn (Builder $q) => $parentsOf($q, fn (Builder $c) => $c->whereKey($targets))),
                'grade_families' => $any->orWhere(fn (Builder $q) => $parentsOf($q, fn (Builder $c) => $c->whereIn('school_grade_id', $targets))),
                default => null,
            };
        });
    }

    /** @return array<int, int> ids de personas o grados elegidos */
    public static function targetIds(StaffPost $post): array
    {
        $column = $post->audience === 'grade_families' ? 'school_grade_id' : 'user_id';

        return $post->targets()->pluck($column)->filter()->map(fn ($id) => (int) $id)->values()->all();
    }

    public static function recipients(StaffPost $post, bool $directors = true): Builder
    {
        return self::users($post->audience, self::targetIds($post), $directors);
    }

    public static function parents(StaffPost $post): Builder
    {
        return self::recipients($post)->whereHas('roles', fn (Builder $r) => $r->where('name', 'parent'));
    }

    /** "Todos", "3 docentes", "Acudientes de 5° de Primaria". */
    public static function label(StaffPost $post): string
    {
        $targets = self::targetIds($post);
        $count = count($targets);

        return match ($post->audience) {
            'some_teachers' => $count === 1 ? '1 docente' : "{$count} docentes",
            'student_families' => 'Acudientes de '.($count === 1 ? '1 estudiante' : "{$count} estudiantes"),
            'grade_families' => 'Acudientes de '.SchoolGrade::whereIn('id', $targets)->orderBy('level')->pluck('name')->join(', ', ' y '),
            default => self::OPTIONS[$post->audience] ?? '',
        };
    }
}
