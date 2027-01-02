<?php

declare(strict_types=1);

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Support\ContactDirectory;

/**
 * Ver y escribir son solo de las dos personas. La supervisión institucional
 * (private_chats.view.all) lee, y únicamente donde participa un estudiante:
 * nunca da permiso de escribir (TODO.md #32).
 */
class DirectConversationPolicy
{
    public function view(User $user, DirectConversation $conversation): bool
    {
        return $conversation->involves($user) && $user->is_active;
    }

    /** La regla de contacto se comprueba en cada envío, no solo al crear. */
    public function send(User $user, DirectConversation $conversation): bool
    {
        return $this->view($user, $conversation)
            && app(ContactDirectory::class)->canTalk($user, $conversation->other($user));
    }

    public function supervise(User $user, DirectConversation $conversation): bool
    {
        return $user->checkPermissionTo('private_chats.view.all') && $conversation->involvesStudent();
    }

    public function moderate(User $user, DirectConversation $conversation): bool
    {
        return $user->checkPermissionTo('private_chats.moderate')
            && ($conversation->involves($user) || $conversation->involvesStudent());
    }
}
