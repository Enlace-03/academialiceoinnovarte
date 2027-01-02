<?php

declare(strict_types=1);

namespace App\Livewire\Community;

use App\Models\User;
use App\Modules\Community\Actions\AnswerMeetingAction;
use App\Modules\Community\Actions\DeleteForumThreadAction;
use App\Modules\Community\Actions\DeleteStaffPostAction;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\StaffPostTypes;
use Illuminate\Database\Eloquent\Builder;
use App\Modules\Community\Support\CommunityAccess;
use App\Modules\Community\Support\ForumListing;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]'])]
class ForumIndex extends Component
{
    private const PER_PAGE = 12;

    #[Url(as: 'ver')]
    public string $filter = '';

    public int $perPage = self::PER_PAGE;

    public bool $creating = false;

    #[Locked]
    public ?string $deletingUuid = null;

    #[Locked]
    public ?string $deletingPostUuid = null;

    public function mount(): void
    {
        abort_unless(CommunityAccess::allowsStaffPosts(auth()->user()), 403);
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
        $this->deletingPostUuid = null;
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

    public function deletePost(): void
    {
        $post = StaffPost::where('uuid', $this->deletingPostUuid)->firstOrFail();
        $this->authorize('delete', $post);
        app(DeleteStaffPostAction::class)->execute(auth()->user(), $post);
        $this->deletingPostUuid = null;
    }

    public function askDeletePost(string $uuid): void
    {
        $this->authorize('delete', StaffPost::where('uuid', $uuid)->firstOrFail());
        $this->deletingPostUuid = $uuid;
    }

    public function answer(string $uuid, string $attendance): void
    {
        $post = StaffPost::where('uuid', $uuid)->firstOrFail();
        $this->authorize('answer', $post);
        app(AnswerMeetingAction::class)->execute($post, auth()->user(), $attendance);
    }

    #[On('staff-post-saved')]
    public function refreshPosts(): void {}

    /** Las publicaciones del filtro, o null si el filtro es de foros. */
    private function staffPosts(User $user, string $filter): ?Builder
    {
        $manages = $user->checkPermissionTo('staff_posts.manage');
        // El acudiente no tiene foros ni filtros: solo lo que le dirigieron.
        $onlyPosts = ! CommunityAccess::allows($user);

        if (! $onlyPosts && ! ($manages ? $filter !== 'estudiantes' : $filter === 'directivos')) {
            return null;
        }

        $this->authorize('viewAny', StaffPost::class);

        $query = StaffPost::query()->visibleTo($user);

        match (true) {
            ! $manages => null,
            $filter === 'cerrados' => $query->closed(),
            $filter === 'publicaciones' => $query->open()->where('type', 'publicacion'),
            $filter === 'reuniones' => $query->open()->whereIn('type', StaffPostTypes::MEETINGS),
            $filter === 'avisos' => $query->open()->where('type', 'aviso'),
            default => $query->open(),
        };

        return $query;
    }

    public function render()
    {
        /** @var User $user */
        $user = auth()->user();
        abort_unless(CommunityAccess::allowsStaffPosts($user), 403);

        $onlyPosts = ! CommunityAccess::allows($user);
        $filter = $onlyPosts ? '' : ForumListing::normalize($user, false, $this->filter);
        $posts = $this->staffPosts($user, $filter);
        $query = $posts ?? ForumListing::query($user, false, $filter);
        $total = (clone $query)->count();

        $items = $posts === null
            ? ForumListing::ordered($query)->limit($this->perPage)->get()
            : $query->openFirst()
                ->withCount(['replies' => fn ($q) => $q->where('is_hidden', false)])
                ->with(['attachments', 'receipts' => fn ($q) => $q->where('user_id', $user->id)])
                ->limit($this->perPage)
                ->get();

        return view('livewire.community.forum-index', [
            'filters' => $onlyPosts ? [] : ForumListing::filters($user, false),
            'current' => $filter,
            'threads' => $posts === null ? $items : collect(),
            'posts' => $posts === null ? collect() : $items,
            'managesPosts' => $user->checkPermissionTo('staff_posts.manage'),
            'deletingPost' => $this->deletingPostUuid ? StaffPost::where('uuid', $this->deletingPostUuid)->first() : null,
            'total' => $total,
            'canCreate' => $user->hasRole('teacher') && $user->checkPermissionTo('forums.create'),
            'isStudent' => $user->hasRole('student'),
            'deleting' => $this->deletingUuid ? ForumThread::where('uuid', $this->deletingUuid)->first() : null,
        ]);
    }
}
