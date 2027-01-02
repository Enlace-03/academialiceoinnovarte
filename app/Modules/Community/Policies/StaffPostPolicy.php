<?php

declare(strict_types=1);

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Models\StaffPost;

/** Publicaciones de directivos: las ven los docentes activos y quien las maneja. */
class StaffPostPolicy
{
    public function viewAny(User $user): bool
    {
        return ($user->hasRole('teacher') && $user->is_active) || $this->create($user);
    }

    public function view(User $user, StaffPost $post): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('staff_posts.manage');
    }

    public function update(User $user, StaffPost $post): bool
    {
        return $this->create($user) && $post->cancelled_at === null;
    }

    public function close(User $user, StaffPost $post): bool
    {
        return $this->update($user, $post);
    }

    public function delete(User $user, StaffPost $post): bool
    {
        return $this->create($user);
    }

    public function cancel(User $user, StaffPost $post): bool
    {
        return $this->create($user) && $post->isMeeting() && $post->cancelled_at === null;
    }

    /** Ocultar respuestas y ver quién leyó o confirmó. */
    public function moderate(User $user, StaffPost $post): bool
    {
        return $this->create($user);
    }

    public function reply(User $user, StaffPost $post): bool
    {
        return $this->view($user, $post) && ! $post->isClosed();
    }

    public function answer(User $user, StaffPost $post): bool
    {
        return $post->isMeeting() && $user->hasRole('teacher') && $user->is_active && ! $post->isClosed();
    }
}
