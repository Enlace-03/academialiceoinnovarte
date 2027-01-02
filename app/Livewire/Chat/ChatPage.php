<?php

declare(strict_types=1);

namespace App\Livewire\Chat;

use App\Livewire\Community\Concerns\ComposesReplies;
use App\Modules\Community\Actions\AnswerMeetingAction;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\ContactDirectory;
use App\Modules\Community\Support\StaffPostAudience;
use App\Modules\Community\Support\StaffPostTypes;
use App\Modules\Community\Actions\HideCommunityContentAction;
use App\Modules\Community\Actions\MarkChatReadAction;
use App\Modules\Community\Actions\SendChatMessageAction;
use App\Modules\Community\Actions\SendDirectMessageAction;
use App\Modules\Community\Actions\SendPrivateChatMessageAction;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Models\PrivateChatThread;
use App\Modules\Community\Support\ChatAccess;
use App\Modules\Community\Support\PersonLabel;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Shared\Support\PortalNavigation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/** /chat: la lista a un lado y la conversación abierta al otro. */
#[Layout('layouts.portal', ['maxWidth' => 'max-w-[1300px]'])]
class ChatPage extends Component
{
    use ComposesReplies, WithFileUploads;

    public const TYPES = ['persona', 'proyecto', 'ciclo', 'grado'];

    private const MAX_SENDS_PER_MINUTE = 15;

    #[Locked]
    public string $type = '';

    #[Locked]
    public string $key = '';

    public int $shown = 30;

    /** Persona preelegida para "Nuevo chat" (?con=uuid desde un perfil). */
    #[Locked]
    public string $with = '';

    /** Tipo de publicación que se está escribiendo desde esta conversación, o ''. */
    public string $compose = '';

    public function mount(?string $type = null, ?string $key = null): void
    {
        abort_if(app(PortalNavigation::class)->roleKey(auth()->user()) === null, 403);

        $this->type = (string) $type;
        $this->key = (string) $key;
        $this->with = (string) request()->query('con', '');

        if ($this->type !== '') {
            $this->chat();
        }
    }

    public function openPost(string $type): void
    {
        $this->authorize('create', StaffPost::class);
        abort_unless($this->postTarget() !== null && in_array($type, ['aviso', 'reunion_virtual'], true), 403);

        $this->compose = $type;
    }

    public function closeForm(): void
    {
        $this->compose = '';
    }

    #[On('staff-post-saved')]
    public function postSaved(): void
    {
        $this->compose = '';
    }

    public function answer(string $uuid, string $attendance): void
    {
        $post = StaffPost::where('uuid', $uuid)->firstOrFail();
        $this->authorize('answer', $post);
        app(AnswerMeetingAction::class)->execute($post, auth()->user(), $attendance);
    }

    /**
     * A quién iría una publicación escrita desde esta conversación, o null si
     * no aplica. A un acudiente se le llega por sus estudiantes.
     *
     * @return array{audience: string, targets: array<int, int>}|null
     */
    private function postTarget(): ?array
    {
        if ($this->type !== 'persona' || ! auth()->user()->can('create', StaffPost::class)) {
            return null;
        }

        $other = $this->chat()->other(auth()->user());

        if ($other->hasRole('teacher')) {
            return ['audience' => 'some_teachers', 'targets' => [$other->id]];
        }

        if ($other->hasRole('parent')) {
            return ['audience' => 'student_families', 'targets' => $other->children()->active()->pluck('users.id')->all()];
        }

        return null;
    }

    /** Avisos y reuniones que un directivo de esta conversación le dirigió a la otra persona. */
    private function posts(DirectConversation $conversation): Collection
    {
        $people = [$conversation->userOne, $conversation->userTwo];
        $cards = collect();

        foreach ($people as $i => $author) {
            if (! $author->hasAnyRole(ContactDirectory::DIRECTOR_ROLES)) {
                continue;
            }

            $query = StaffPost::query()->where('created_by_user_id', $author->id)->whereIn('type', ['aviso', ...StaffPostTypes::MEETINGS]);
            StaffPostAudience::addressedTo($query, $people[1 - $i]);

            $cards = $cards->concat($query
                ->withCount(['replies' => fn ($q) => $q->where('is_hidden', false)])
                ->with(['attachments', 'receipts' => fn ($q) => $q->where('user_id', auth()->id())])
                ->latest('id')->limit(20)->get());
        }

        return $cards;
    }

    public function older(): void
    {
        $this->shown += 30;
    }

    public function send(): void
    {
        $chat = $this->chat();
        abort_unless(ChatAccess::writes(auth()->user(), $chat), 403);
        $files = $this->splitUploads();

        $throttle = 'chat-send:'.auth()->id();

        if (RateLimiter::tooManyAttempts($throttle, self::MAX_SENDS_PER_MINUTE)) {
            throw ValidationException::withMessages(['content' => 'Estás enviando mensajes muy rápido. Espera un momento e inténtalo de nuevo.']);
        }

        RateLimiter::hit($throttle, 60);

        match (true) {
            $chat instanceof DirectConversation => app(SendDirectMessageAction::class)
                ->execute($chat, auth()->user(), ['content' => $this->content] + $files),
            $chat instanceof PrivateChatThread => app(SendPrivateChatMessageAction::class)
                ->execute($chat->project, $chat->type, $chat->student, $chat->team, auth()->user(), $this->content, $files),
            default => app(SendChatMessageAction::class)->execute($chat, auth()->user(), $this->content, $files),
        };

        $this->clearComposer();
        $this->dispatch('chat-updated');
    }

    public function hide(int $messageId): void
    {
        $chat = $this->chat();
        abort_unless(ChatAccess::moderates(auth()->user(), $chat), 403);

        app(HideCommunityContentAction::class)->execute($this->relation($chat)->findOrFail($messageId), auth()->user());
        $this->dispatch('chat-updated');
    }

    /** La conversación de la URL, autorizada de nuevo en cada petición. */
    private function chat(): DirectConversation|PrivateChatThread|Group|SchoolGrade
    {
        $chat = match ($this->type) {
            'persona' => DirectConversation::where('uuid', $this->key)->firstOrFail(),
            'proyecto' => PrivateChatThread::where('uuid', $this->key)->whereHas('project')->firstOrFail(),
            'ciclo' => Group::where('uuid', $this->key)->firstOrFail(),
            'grado' => SchoolGrade::where('level', ctype_digit($this->key) ? (int) $this->key : -1)->firstOrFail(),
            default => abort(404),
        };

        abort_unless(ChatAccess::reads(auth()->user(), $chat), 403);

        return $chat;
    }

    private function relation(DirectConversation|PrivateChatThread|Group|SchoolGrade $chat)
    {
        return $chat instanceof Group || $chat instanceof SchoolGrade ? $chat->chatMessages() : $chat->messages();
    }

    private function header(DirectConversation|PrivateChatThread|Group|SchoolGrade $chat): array
    {
        $user = auth()->user();

        if ($chat instanceof DirectConversation) {
            $person = $chat->other($user);

            return ['name' => $person->name, 'detail' => PersonLabel::for($person), 'person' => $person];
        }

        if ($chat instanceof PrivateChatThread) {
            $name = $chat->type === 'team'
                ? 'Equipo: '.($chat->team?->name ?? $chat->project->title)
                : ($chat->student_id === $user->id ? 'Proyecto: '.$chat->project->title : ($chat->student?->name ?? 'Estudiante'));

            return ['name' => $name, 'detail' => 'Proyecto: '.$chat->project->title, 'person' => null];
        }

        return [
            'name' => $chat instanceof SchoolGrade ? $chat->name : 'Ciclo '.($chat->cycle?->name ?? $chat->name),
            'detail' => 'Chat de grupo',
            'person' => null,
        ];
    }

    public function render()
    {
        if ($this->type === '') {
            return view('livewire.chat.chat-page', ['open' => null]);
        }

        $user = auth()->user();
        $chat = $this->chat();
        $moderates = ChatAccess::moderates($user, $chat);

        $messages = $this->relation($chat)
            ->when(! $moderates, fn ($query) => $query->where('is_hidden', false))
            ->with(['user', 'attachments'])
            ->reorder('id', 'desc')
            ->limit($this->shown + 1)
            ->get();

        app(MarkChatReadAction::class)->execute($user, $chat);

        $hasOlder = $messages->count() > $this->shown;
        $shown = $messages->take($this->shown)->reverse()->values();

        if ($chat instanceof DirectConversation) {
            // Con mensajes sin mostrar, las tarjetas más antiguas esperan a "Ver anteriores".
            $cards = $this->posts($chat)->when($hasOlder, fn (Collection $all) => $all->where('created_at', '>=', $shown->first()?->created_at));
            $shown = $shown->concat($cards)->sortBy('created_at')->values();
        }

        return view('livewire.chat.chat-page', [
            'open' => $this->header($chat),
            'hasOlder' => $hasOlder,
            'days' => $this->byDay($shown),
            'postTarget' => $this->postTarget(),
            'managesPosts' => $user->checkPermissionTo('staff_posts.manage'),
            'writes' => ChatAccess::writes($user, $chat),
            'moderates' => $moderates,
            'supervised' => $chat instanceof PrivateChatThread || ($chat instanceof DirectConversation && $chat->involvesStudent()),
        ]);
    }

    /** @return Collection<string, Collection> mensajes por día, en hora de Colombia */
    private function byDay(Collection $messages): Collection
    {
        return $messages->groupBy(fn ($message) => $message->created_at->copy()->timezone(config('innovartec.timezone'))->toDateString());
    }
}
