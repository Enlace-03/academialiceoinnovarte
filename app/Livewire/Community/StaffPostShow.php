<?php

declare(strict_types=1);

namespace App\Livewire\Community;

use App\Livewire\Community\Concerns\ComposesReplies;
use App\Models\User;
use App\Modules\Community\Actions\AnswerMeetingAction;
use App\Modules\Community\Actions\CancelStaffMeetingAction;
use App\Modules\Community\Actions\CloseStaffPostAction;
use App\Modules\Community\Actions\DeleteStaffPostAction;
use App\Modules\Community\Actions\ExtendStaffPostAction;
use App\Modules\Community\Actions\HideCommunityContentAction;
use App\Modules\Community\Actions\MarkStaffPostReadAction;
use App\Modules\Community\Actions\ReplyToStaffPostAction;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\PostingThrottle;
use App\Modules\Community\Support\StaffPostStats;
use App\Modules\Shared\Support\SchoolClock;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class StaffPostShow extends Component
{
    use ComposesReplies, WithFileUploads;

    private const PAGE = 30;

    #[Locked]
    public string $postUuid = '';

    public string $search = '';

    public int $limit = self::PAGE;

    public bool $editing = false;

    /** 'close', 'delete', 'cancel', 'extend' o vacío. */
    public string $confirming = '';

    public ?int $hidingReplyId = null;

    public string $newDate = '';

    /** Grupo cuyos nombres se muestran ("Asistirán", "Sin leer"…). */
    public string $showing = '';

    public function mount(StaffPost $post): void
    {
        $this->authorize('view', $post);
        $this->postUuid = $post->uuid;
        app(MarkStaffPostReadAction::class)->execute($post, auth()->user());
    }

    private function post(): StaffPost
    {
        $post = StaffPost::where('uuid', $this->postUuid)->firstOrFail();
        $this->authorize('view', $post);

        return $post;
    }

    public function send(): void
    {
        $post = $this->post();
        $this->authorize('reply', $post);
        $split = $this->splitUploads();
        PostingThrottle::hit(auth()->user(), 'content');

        app(ReplyToStaffPostAction::class)->execute($post, auth()->user(), $split + ['content' => $this->content]);

        $this->clearComposer();
    }

    public function sendReply(): void
    {
        $post = $this->post();
        $this->authorize('reply', $post);
        $this->validate(['replyContent' => 'required|string|max:2000'], ['replyContent.required' => 'Escribe tu respuesta.']);
        PostingThrottle::hit(auth()->user(), 'replyContent');

        app(ReplyToStaffPostAction::class)->execute($post, auth()->user(), [
            'content' => $this->replyContent,
            'parent_reply_id' => $this->replyingTo,
        ]);

        $this->cancelReply();
    }

    public function showOlder(): void
    {
        $this->limit += self::PAGE;
    }

    public function answer(string $attendance): void
    {
        $post = $this->post();
        $this->authorize('answer', $post);
        app(AnswerMeetingAction::class)->execute($post, auth()->user(), $attendance);
        $this->showing = '';
    }

    public function changeAnswer(): void
    {
        $this->showing = 'answer';
    }

    public function toggleNames(string $group): void
    {
        $this->authorize('moderate', $this->post());
        $this->showing = $this->showing === $group ? '' : $group;
    }

    public function askHide(int $id): void
    {
        $this->authorize('moderate', $this->post());
        $this->hidingReplyId = $id;
    }

    public function hideReply(): void
    {
        $post = $this->post();
        $this->authorize('moderate', $post);
        app(HideCommunityContentAction::class)->execute($post->replies()->findOrFail($this->hidingReplyId), auth()->user());
        $this->hidingReplyId = null;
    }

    public function ask(string $what): void
    {
        $ability = ['close' => 'close', 'extend' => 'close', 'delete' => 'delete', 'cancel' => 'cancel'][$what] ?? null;
        abort_if($ability === null, 404);
        $this->authorize($ability, $this->post());
        $this->confirming = $what;
        $this->newDate = '';
    }

    public function cancelAsk(): void
    {
        $this->confirming = '';
        $this->hidingReplyId = null;
        $this->resetErrorBag();
    }

    public function closePost(): void
    {
        $post = $this->post();
        $this->authorize('close', $post);
        app(CloseStaffPostAction::class)->execute($post);
        $this->confirming = '';
    }

    public function extend(): void
    {
        $post = $this->post();
        $this->authorize('close', $post);
        $this->validate(['newDate' => 'required|date_format:Y-m-d'], ['newDate.*' => 'Elige la fecha.']);
        app(ExtendStaffPostAction::class)->execute($post, $this->newDate);
        $this->confirming = '';
    }

    public function cancelMeeting(): void
    {
        $post = $this->post();
        $this->authorize('cancel', $post);
        app(CancelStaffMeetingAction::class)->execute(auth()->user(), $post);
        $this->confirming = '';
    }

    public function deletePost()
    {
        $post = $this->post();
        $this->authorize('delete', $post);
        app(DeleteStaffPostAction::class)->execute(auth()->user(), $post);

        return $this->redirectRoute('portal.forums', navigate: true);
    }

    #[On('staff-post-updated')]
    public function closeForm(): void
    {
        $this->editing = false;
    }

    public function render()
    {
        /** @var User $user */
        $user = auth()->user();
        $post = $this->post()->load('attachments', 'creator');

        $roots = $post->replies()->whereNull('parent_reply_id')->where('is_hidden', false);
        $total = (clone $roots)->count();
        $replies = $roots
            ->with([
                'user.roles', 'attachments',
                'replies' => fn ($q) => $q->where('is_hidden', false)->with('user.roles', 'attachments')->oldest()->orderBy('id'),
            ])
            ->latest()->orderByDesc('id')
            ->limit($this->limit)
            ->get()
            ->reverse();

        $side = StaffPost::query()
            ->when(trim($this->search) !== '', fn ($q) => $q->where('title', 'like', '%'.trim($this->search).'%'))
            ->openFirst()
            ->limit(20)
            ->get();

        $manages = $user->can('moderate', $post);

        return view('livewire.community.staff-post-show', [
            'post' => $post,
            'replies' => $replies,
            'hasOlder' => $total > $replies->count(),
            'side' => $side,
            'manages' => $manages,
            'stats' => $manages ? StaffPostStats::for(collect([$post]))[$post->id] : [],
            'attendance' => $user->can('answer', $post) || $user->hasRole('teacher') ? $post->receipts()->where('user_id', $user->id)->value('attendance') : null,
            'canAnswer' => $user->can('answer', $post),
            'canReply' => $user->can('reply', $post),
            'hiding' => $this->hidingReplyId ? $post->replies()->with('user')->find($this->hidingReplyId) : null,
            'today' => SchoolClock::today()->toDateString(),
        ]);
    }
}
