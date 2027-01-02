<?php

declare(strict_types=1);

namespace App\Livewire\Chat;

use App\Modules\Community\Actions\ListInboxAction;
use App\Modules\Shared\Support\PortalNavigation;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatList extends Component
{
    #[Locked]
    public string $activeType = '';

    #[Locked]
    public string $activeKey = '';

    public string $filter = '';

    public string $q = '';

    public int $limit = 30;

    public function showOnly(string $filter): void
    {
        $this->filter = $filter;
        $this->limit = 30;
    }

    public function more(): void
    {
        $this->limit += 30;
    }

    #[On('chat-updated')]
    public function refreshList(): void {}

    public function render()
    {
        $rows = app(ListInboxAction::class)->execute(auth()->user(), $this->filter, $this->q);

        return view('livewire.chat.chat-list', [
            'items' => $rows->take($this->limit),
            'hasMore' => $rows->count() > $this->limit,
            'filters' => ListInboxAction::FILTERS[app(PortalNavigation::class)->roleKey(auth()->user())] ?? [],
        ]);
    }
}
