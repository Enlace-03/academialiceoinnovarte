<?php

declare(strict_types=1);

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Models\ForumPost;
use App\Modules\Community\Models\ForumThread;

/** Todo delega en el hilo. Responder y "me gusta" exigen además que esté abierto. */
class ForumPostPolicy
{
    public function view(User $user, ForumPost $post): bool
    {
        $thread = $post->thread;

        if ($thread === null || ! app(ForumThreadPolicy::class)->view($user, $thread)) {
            return false;
        }

        if ($user->isStaff()) {
            return true;
        }

        return ! $post->is_hidden && ! ($post->parentPost?->is_hidden ?? false);
    }

    public function create(User $user, ForumThread $thread): bool
    {
        return ! $thread->isClosed()
            && ! $thread->trashed()
            && app(ForumThreadPolicy::class)->view($user, $thread);
    }

    public function hide(User $user, ForumPost $post): bool
    {
        return $post->thread !== null && app(ForumThreadPolicy::class)->hide($user, $post->thread);
    }

    public function like(User $user, ForumPost $post): bool
    {
        return $this->view($user, $post) && ! $post->thread->isClosed();
    }

    public function viewLikers(User $user, ForumPost $post): bool
    {
        return $user->isStaff() && $this->view($user, $post);
    }
}
