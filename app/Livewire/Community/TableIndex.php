<?php

declare(strict_types=1);

namespace App\Livewire\Community;

use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Support\CommunityAccess;
use App\Modules\Community\Support\ForumListing;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Mesas interactivas. El estudiante ve la lista; el personal, la lista con la
 * primera mesa abierta al lado (en móvil, solo la lista).
 */
#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class TableIndex extends Component
{
    private const PER_PAGE = 12;

    #[Url(as: 'ver')]
    public string $filter = '';

    public int $perPage = self::PER_PAGE;

    public bool $creating = false;

    public function mount(): void
    {
        abort_unless(CommunityAccess::allows(auth()->user()), 403);
    }

    public function showOnly(string $filter): void
    {
        $this->filter = ForumListing::normalize(auth()->user(), true, $filter);
        $this->perPage = self::PER_PAGE;
    }

    public function more(): void
    {
        $this->perPage += self::PER_PAGE;
    }

    #[On('close-thread-form')]
    public function closeForm(): void
    {
        $this->creating = false;
    }

    public function render()
    {
        $user = auth()->user();
        abort_unless(CommunityAccess::allows($user), 403);

        $filter = ForumListing::normalize($user, true, $this->filter);
        $query = ForumListing::query($user, true, $filter);
        $total = (clone $query)->count();
        $isStudent = $user->hasRole('student');

        return view('livewire.community.table-index', [
            'filters' => ForumListing::filters($user, true),
            'current' => $filter,
            'tables' => $isStudent || $total === 0 ? ForumListing::ordered($query)->limit($this->perPage)->get() : collect(),
            'first' => ! $isStudent && $total > 0 ? ForumListing::ordered($query)->first() : null,
            'total' => $total,
            'isStudent' => $isStudent,
            'canCreate' => $user->can('create', [ForumThread::class, null]),
        ]);
    }
}
