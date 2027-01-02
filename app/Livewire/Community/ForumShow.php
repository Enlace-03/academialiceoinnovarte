<?php

declare(strict_types=1);

namespace App\Livewire\Community;

use App\Livewire\Community\Concerns\ComposesReplies;
use App\Models\User;
use App\Modules\Community\Actions\CloseForumThreadAction;
use App\Modules\Community\Actions\CreateForumPostAction;
use App\Modules\Community\Actions\DeleteForumThreadAction;
use App\Modules\Community\Actions\ExtendForumThreadAction;
use App\Modules\Community\Actions\HideCommunityContentAction;
use App\Modules\Community\Actions\ToggleForumPostLikeAction;
use App\Modules\Community\Models\ForumPost;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Support\CommunityAccess;
use App\Modules\Community\Support\ForumListing;
use App\Modules\Community\Support\PostingThrottle;
use App\Modules\Shared\Support\SchoolClock;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class ForumShow extends Component
{
    use ComposesReplies, WithFileUploads;

    private const PAGE = 30;

    #[Locked]
    public string $threadUuid = '';

    /** Dentro de /mesas: en móvil se ve la lista y no el detalle. */
    #[Locked]
    public bool $embedded = false;

    #[Url(as: 'ver')]
    public string $filter = '';

    public string $search = '';

    public int $limit = self::PAGE;

    public bool $editing = false;

    /** 'close', 'delete', 'extend' o vacío. */
    public string $confirming = '';

    public ?int $hidingPostId = null;

    public string $newDate = '';

    public function mount(ForumThread $thread, bool $embedded = false): void
    {
        abort_unless(CommunityAccess::allows(auth()->user()), 403);
        $this->authorize('view', $thread);
        $this->threadUuid = $thread->uuid;
        $this->embedded = $embedded;

        // Cada hilo tiene su ruta: una mesa abierta como foro (o al revés) va a la suya.
        if (! $embedded && request()->routeIs('portal.forums.show', 'portal.tables.show')) {
            $route = $thread->isTable() ? 'portal.tables.show' : 'portal.forums.show';

            if (! request()->routeIs($route)) {
                $this->redirectRoute($route, $thread);
            }
        }
    }

    private function thread(): ForumThread
    {
        $thread = ForumThread::where('uuid', $this->threadUuid)->firstOrFail();
        $this->authorize('view', $thread);

        return $thread;
    }

    /** El post se busca siempre dentro del hilo abierto: el id llega del navegador. */
    private function post(int $id): ForumPost
    {
        return $this->thread()->posts()->findOrFail($id);
    }

    public function send(): void
    {
        $thread = $this->thread();
        $this->authorize('create', [ForumPost::class, $thread]);
        $split = $this->splitUploads();
        PostingThrottle::hit(auth()->user(), 'content');

        app(CreateForumPostAction::class)->execute($thread, auth()->user(), $split + [
            'content' => $this->content,
            'links' => [trim($this->link)],
        ]);

        $this->clearComposer();
    }

    public function sendReply(): void
    {
        $thread = $this->thread();
        $this->authorize('create', [ForumPost::class, $thread]);
        $this->validate(['replyContent' => 'required|string|max:2000'], ['replyContent.required' => 'Escribe tu respuesta.']);
        PostingThrottle::hit(auth()->user(), 'replyContent');

        app(CreateForumPostAction::class)->execute($thread, auth()->user(), [
            'content' => $this->replyContent,
            'parent_post_id' => $this->replyingTo,
        ]);

        $this->cancelReply();
    }

    public function toggleLike(int $id): void
    {
        $post = $this->post($id);
        $this->authorize('like', $post);
        app(ToggleForumPostLikeAction::class)->execute($post, auth()->user());
    }

    public function showOlder(): void
    {
        $this->limit += self::PAGE;
    }

    public function askHide(int $id): void
    {
        $this->authorize('hide', $this->post($id));
        $this->hidingPostId = $id;
    }

    public function hidePost(): void
    {
        $post = $this->post((int) $this->hidingPostId);
        $this->authorize('hide', $post);
        app(HideCommunityContentAction::class)->execute($post, auth()->user());
        $this->hidingPostId = null;
    }

    public function ask(string $what): void
    {
        $this->authorize($what === 'delete' ? 'delete' : 'close', $this->thread());
        $this->confirming = in_array($what, ['close', 'delete', 'extend'], true) ? $what : '';
        $this->newDate = '';
    }

    public function cancelAsk(): void
    {
        $this->confirming = '';
        $this->hidingPostId = null;
        $this->resetErrorBag();
    }

    public function closeThread(): void
    {
        $thread = $this->thread();
        $this->authorize('close', $thread);
        app(CloseForumThreadAction::class)->execute(auth()->user(), $thread);
        $this->confirming = '';
    }

    public function extend(): void
    {
        $thread = $this->thread();
        $this->authorize('close', $thread);
        $this->validate(['newDate' => 'required|date_format:Y-m-d'], ['newDate.*' => 'Elige la fecha.']);
        app(ExtendForumThreadAction::class)->execute(auth()->user(), $thread, $this->newDate);
        $this->confirming = '';
    }

    public function deleteThread()
    {
        $thread = $this->thread();
        $this->authorize('delete', $thread);
        $route = $thread->isTable() ? 'portal.tables' : 'portal.forums';
        app(DeleteForumThreadAction::class)->execute(auth()->user(), $thread);

        return $this->redirectRoute($route, navigate: true);
    }

    #[On('thread-saved')]
    #[On('close-thread-form')]
    public function closeForm(): void
    {
        $this->editing = false;
    }

    public function render()
    {
        /** @var User $user */
        $user = auth()->user();
        $thread = $this->thread();
        $tables = $thread->isTable();
        $filter = ForumListing::normalize($user, $tables, $this->filter);

        $roots = $thread->posts()->whereNull('parent_post_id')->where('is_hidden', false);
        $total = (clone $roots)->count();
        $posts = $roots
            ->with([
                'user.schoolGrade.cycle', 'user.roles', 'photos', 'attachments',
                'replies' => fn ($q) => $q->where('is_hidden', false)->with('user.schoolGrade.cycle', 'user.roles', 'photos', 'attachments')->withCount('likes')->withExists(['likes as liked' => fn ($l) => $l->whereKey($user->id)])->oldest()->orderBy('id'),
            ])
            ->withCount('likes')
            ->withExists(['likes as liked' => fn ($l) => $l->whereKey($user->id)])
            ->latest()->orderByDesc('id')
            ->limit($this->limit)
            ->get()
            ->reverse();

        $side = ForumListing::ordered(ForumListing::query($user, $tables, $filter))
            ->when(trim($this->search) !== '', fn ($q) => $q->where('title', 'like', '%'.trim($this->search).'%'))
            ->limit(20)
            ->get();

        return view('livewire.community.forum-show', [
            'thread' => $thread->loadMissing('attachments', 'schoolGrade', 'cycle', 'project', 'creator'),
            'tables' => $tables,
            'posts' => $posts,
            'hasOlder' => $total > $posts->count(),
            'side' => $side,
            'current' => $filter,
            'filters' => ForumListing::filters($user, $tables),
            'canPost' => $user->can('create', [ForumPost::class, $thread]),
            'canModerate' => $user->can('hide', $thread),
            'showCycle' => $tables || ($thread->kind !== 'proyecto' && $thread->school_grade_id === null),
            'hiding' => $this->hidingPostId ? $thread->posts()->with('user')->find($this->hidingPostId) : null,
            'today' => SchoolClock::today()->toDateString(),
        ]);
    }
}
