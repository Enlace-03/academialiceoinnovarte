<?php

declare(strict_types=1);

namespace App\Livewire\Chat;

use App\Modules\Community\Actions\HideCommunityContentAction;
use App\Modules\Community\Actions\RecordSupervisionViewAction;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Models\PrivateChatThread;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * /chat/supervision: solo lectura de las conversaciones donde participa un
 * estudiante (Ley 1620 y Ley 1581, TODO.md #32). No escribe ni marca leído, y
 * cada conversación abierta deja registro. Docente ↔ acudiente no aparece.
 */
#[Layout('layouts.portal', ['maxWidth' => 'max-w-[900px]'])]
class ChatSupervision extends Component
{
    public const TYPES = ['persona', 'proyecto'];

    #[Locked]
    public string $type = '';

    #[Locked]
    public string $key = '';

    public string $q = '';

    public int $limit = 30;

    public function mount(?string $type = null, ?string $key = null): void
    {
        $this->authorizeSupervision();
        $this->type = (string) $type;
        $this->key = (string) $key;

        if ($this->type !== '') {
            app(RecordSupervisionViewAction::class)->execute(auth()->user(), $this->chat());
        }
    }

    public function more(): void
    {
        $this->limit += 30;
    }

    public function hide(int $messageId): void
    {
        $chat = $this->chat();
        abort_unless(auth()->user()->checkPermissionTo('private_chats.moderate'), 403);

        app(HideCommunityContentAction::class)->execute($chat->messages()->findOrFail($messageId), auth()->user());
    }

    private function authorizeSupervision(): void
    {
        abort_unless(auth()->user()->checkPermissionTo('private_chats.view.all'), 403);
    }

    private function chat(): DirectConversation|PrivateChatThread
    {
        $this->authorizeSupervision();

        if ($this->type === 'proyecto') {
            return PrivateChatThread::where('uuid', $this->key)->whereHas('project')->firstOrFail();
        }

        abort_unless($this->type === 'persona', 404);
        $conversation = DirectConversation::where('uuid', $this->key)->firstOrFail();
        abort_unless(Gate::allows('supervise', $conversation), 403);

        return $conversation;
    }

    /** El estudiante primero. */
    private function names(DirectConversation $conversation): string
    {
        $people = $conversation->userOne->hasRole('student')
            ? [$conversation->userOne, $conversation->userTwo]
            : [$conversation->userTwo, $conversation->userOne];

        return $people[0]->name.' y '.$people[1]->name;
    }

    private function rows(): \Illuminate\Support\Collection
    {
        $name = trim($this->q) === '' ? null : '%'.addcslashes(trim($this->q), '%_\\').'%';
        $isStudent = fn (Builder $q) => $q->whereHas('roles', fn (Builder $r) => $r->where('name', 'student'));

        $direct = DirectConversation::query()
            ->where(fn (Builder $q) => $q->whereHas('userOne', $isStudent)->orWhereHas('userTwo', $isStudent))
            ->when($name, fn (Builder $q) => $q->where(fn (Builder $either) => $either
                ->whereHas('userOne', fn (Builder $u) => $u->where('name', 'like', $name))
                ->orWhereHas('userTwo', fn (Builder $u) => $u->where('name', 'like', $name))))
            ->with(['userOne.roles', 'userTwo.roles'])
            ->orderByDesc('last_message_at')->limit($this->limit + 1)->get()
            ->map(fn (DirectConversation $c) => [
                'type' => 'persona', 'key' => $c->uuid, 'name' => $this->names($c),
                'detail' => 'Mensajes directos', 'at' => $c->last_message_at,
            ]);

        $threads = PrivateChatThread::query()
            ->whereHas('project')
            ->when($name, fn (Builder $q) => $q->where(fn (Builder $either) => $either
                ->whereHas('student', fn (Builder $u) => $u->where('name', 'like', $name))
                ->orWhereHas('team', fn (Builder $t) => $t->where('name', 'like', $name))
                ->orWhereHas('project', fn (Builder $p) => $p->where('title', 'like', $name))))
            ->with(['project:id,title', 'student:id,name', 'team:id,name'])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')->limit($this->limit + 1)->get()
            ->map(fn (PrivateChatThread $t) => [
                'type' => 'proyecto', 'key' => $t->uuid,
                'name' => $t->type === 'team' ? 'Equipo: '.($t->team?->name ?? 'sin nombre') : ($t->student?->name ?? 'Estudiante'),
                'detail' => 'Proyecto: '.$t->project->title,
                'at' => $t->messages_max_created_at ? \Illuminate\Support\Carbon::parse($t->messages_max_created_at) : null,
            ]);

        return $direct->concat($threads)->sortByDesc(fn (array $row) => $row['at']?->getTimestamp() ?? 0)->values();
    }

    public function render()
    {
        if ($this->type === '') {
            $rows = $this->rows();

            return view('livewire.chat.chat-supervision', ['rows' => $rows->take($this->limit), 'hasMore' => $rows->count() > $this->limit, 'chat' => null]);
        }

        $chat = $this->chat();
        $moderates = auth()->user()->checkPermissionTo('private_chats.moderate');

        return view('livewire.chat.chat-supervision', [
            'chat' => $chat,
            'title' => $chat instanceof DirectConversation
                ? $this->names($chat)
                : ($chat->type === 'team' ? 'Equipo: '.($chat->team?->name ?? '') : ($chat->student?->name ?? 'Estudiante')).' · '.$chat->project->title,
            'messages' => $chat->messages()
                ->when(! $moderates, fn ($q) => $q->where('is_hidden', false))
                ->with(['user', 'attachments'])->oldest('id')->get(),
            'moderates' => $moderates,
        ]);
    }
}
