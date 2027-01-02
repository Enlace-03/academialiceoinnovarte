<?php

declare(strict_types=1);

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Community\Support\StaffPostAudience;

/**
 * Quien crea o edita eventos ve todos. Los demás, solo los dirigidos a su rol
 * y a su grado (o al de sus hijos). SchoolEvent::visibleTo() es la misma regla.
 */
class SchoolEventPolicy
{
    public function view(User $user, SchoolEvent $event): bool
    {
        $post = $event->meetingPost;

        if ($post !== null) {
            return StaffPostAudience::manages($user) || (! $event->trashed() && StaffPostAudience::includes($user, $post));
        }

        if ($user->checkPermissionTo('events.create') || $user->checkPermissionTo('events.update.all')) {
            return true;
        }

        if ($event->trashed()) {
            return false;
        }

        $grades = $event->grades->pluck('id');
        $includes = fn (iterable $ids): bool => $grades->isEmpty() || $grades->intersect($ids)->isNotEmpty();

        return ($user->hasRole('teacher') && $event->for_teachers)
            || ($user->hasRole('parent') && $event->for_families && $includes($user->children()->active()->pluck('school_grade_id')->filter()))
            || ($user->hasRole('student') && $event->for_students && $includes(array_filter([$user->school_grade_id])));
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('events.create');
    }

    public function update(User $user, SchoolEvent $event): bool
    {
        // El evento de una reunión de directivos se cambia desde la reunión.
        if ($event->staffPost()->exists()) {
            return false;
        }

        return $user->checkPermissionTo('events.update.all')
            || ($user->checkPermissionTo('events.update.own') && $event->created_by_user_id === $user->id);
    }

    public function delete(User $user, SchoolEvent $event): bool
    {
        return $this->update($user, $event);
    }
}
