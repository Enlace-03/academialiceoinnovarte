<?php

declare(strict_types=1);

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Support\ForumKinds;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Policies\ProjectPolicy;

/**
 * Quién ve un foro o una mesa. ForumThread::scopeVisibleTo() es la misma
 * regla en forma de consulta; un test compara las dos.
 */
class ForumThreadPolicy
{
    public function view(User $user, ForumThread $thread): bool
    {
        if ($this->moderates($user)) {
            return true;
        }

        if ($user->isStaff()) {
            if ($thread->created_by === $user->id) {
                return true;
            }

            if ($thread->isTable() && $user->hasRole('teacher')) {
                return true;
            }

            return $thread->kind === ForumKinds::PROJECT
                && $thread->project !== null
                && app(ProjectPolicy::class)->viewAsStaff($user, $thread->project);
        }

        if (! $user->hasRole('student') || $thread->is_hidden || $thread->trashed()) {
            return false;
        }

        if ($thread->kind === ForumKinds::PROJECT) {
            return $thread->project !== null && app(ProjectPolicy::class)->view($user, $thread->project);
        }

        return $this->audienceIncludes($thread, $user);
    }

    /** Con proyecto: hilo dentro de él (también estudiantes). Sin proyecto: foro abierto o mesa. */
    public function create(User $user, ?Project $project = null): bool
    {
        if ($project === null) {
            return $user->checkPermissionTo('forums.create');
        }

        return app(ProjectPolicy::class)->view($user, $project);
    }

    public function update(User $user, ForumThread $thread): bool
    {
        return $this->manages($user, $thread);
    }

    public function close(User $user, ForumThread $thread): bool
    {
        return $this->manages($user, $thread);
    }

    public function delete(User $user, ForumThread $thread): bool
    {
        return $this->manages($user, $thread);
    }

    public function hide(User $user, ForumThread $thread): bool
    {
        return $this->manages($user, $thread);
    }

    /** El autor si es personal, quien pueda editar el proyecto, o quien modera. */
    private function manages(User $user, ForumThread $thread): bool
    {
        if ($this->moderates($user)) {
            return true;
        }

        if (! $user->isStaff()) {
            return false;
        }

        return $thread->created_by === $user->id
            || ($thread->project !== null && app(ProjectPolicy::class)->update($user, $thread->project));
    }

    private function moderates(User $user): bool
    {
        return $user->checkPermissionTo('forums.moderate');
    }

    private function audienceIncludes(ForumThread $thread, User $student): bool
    {
        if ($thread->school_grade_id !== null) {
            return $thread->school_grade_id === $student->school_grade_id;
        }

        if ($thread->cycle_id !== null) {
            return $student->schoolGrade?->cycle_id === $thread->cycle_id;
        }

        return true;
    }
}
