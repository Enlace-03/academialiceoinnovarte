<?php

declare(strict_types=1);

namespace App\Livewire\Community;

use App\Models\User;
use App\Modules\Community\Actions\DeleteForumThreadAction;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Support\CommunityAccess;
use App\Modules\Community\Support\ForumListing;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.portal', ['maxWidth' => 'max-w-[1010px]'])]
class ForumIndex extends Component
{
    private const PER_PAGE = 12;

    #[Url(as: 'ver')]
    public string $filter = '';

    public int $perPage = self::PER_PAGE;

    public bool $creating = false;

    #[Locked]
    public ?string $deletingUuid = null;

    public function mount(): void
    {
        abort_unless(CommunityAccess::allows(auth()->user()), 403);
    }

    public function showOnly(string $filter): void
    {
        $this->filter = ForumListing::normalize(auth()->user(), false, $filter);
        $this->perPage = self::PER_PAGE;
    }

    public function more(): void
    {
        $this->perPage += self::PER_PAGE;
    }

    public function askDelete(string $uuid): void
    {
        $this->authorize('delete', ForumThread::where('uuid', $uuid)->firstOrFail());
        $this->deletingUuid = $uuid;
    }

    public function cancelDelete(): void
    {
        $this->deletingUuid = null;
    }

    public function delete(): void
    {
        $thread = ForumThread::where('uuid', $this->deletingUuid)->firstOrFail();
        $this->authorize('delete', $thread);
        app(DeleteForumThreadAction::class)->execute(auth()->user(), $thread);
        $this->deletingUuid = null;
    }

    #[On('close-thread-form')]
    public function closeForm(): void
    {
        $this->creating = false;
    }

    public function render()
    {
        /** @var User $user */
        $user = auth()->user();
        abort_unless(CommunityAccess::allows($user), 403);

        $filter = ForumListing::normalize($user, false, $this->filter);
        $query = ForumListing::query($user, false, $filter);
        $total = (clone $query)->count();

        return view('livewire.community.forum-index', [
            'filters' => ForumListing::filters($user, false),
            'current' => $filter,
            'threads' => ForumListing::ordered($query)->limit($this->perPage)->get(),
            'total' => $total,
            'canCreate' => $user->hasRole('teacher') && $user->checkPermissionTo('forums.create'),
            'isStudent' => $user->hasRole('student'),
            'deleting' => $this->deletingUuid ? ForumThread::where('uuid', $this->deletingUuid)->first() : null,
        ]);
    }
}
