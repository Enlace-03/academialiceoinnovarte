<?php

declare(strict_types=1);

namespace App\Livewire\Staff;

use App\Modules\Identity\Models\DataAuthorization;
use App\Filament\Academic\Resources\Projects\ProjectResource;
use App\Modules\Assessment\Models\Rubric;
use App\Models\User;
use App\Modules\Community\Actions\ListInboxAction;
use App\Modules\Community\Actions\ResolveMonthEventMarksAction;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\ForumKinds;
use App\Modules\Community\Support\ForumListing;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Shared\Support\PortalNavigation;
use Livewire\Component;

/**
 * Escritorio del docente. Cada enlace va a su pantalla en /academia mientras no
 * exista la nueva, y solo aparece si la Policy lo permite.
 */
class TeacherDashboard extends Component
{
    protected string $role = 'teacher';

    public function render()
    {
        $user = auth()->user();
        $navigation = app(PortalNavigation::class);
        abort_unless($navigation->roleKey($user) === $this->role, 403);

        $director = $this->role === 'director';
        $projectUrl = fn (int $id): ?string => ProjectResource::canAccess()
            ? ProjectResource::getUrl('index', panel: 'academic').'/'.$id
            : null;

        // Rectoría y coordinación ven aquí lo último que publicaron para los docentes.
        $staffPosts = $director ? StaffPost::query()->latest()->orderByDesc('id')->limit(2)->get() : collect();

        $threads = ForumListing::ordered(ForumThread::query()
            ->visibleTo($user)
            ->where('forum_threads.is_hidden', false)
            ->where('kind', '!=', ForumKinds::TABLE)
            ->unless($director, fn ($q) => $q->where(fn ($mine) => $mine->where('forum_threads.created_by', $user->id)
                ->orWhereHas('project', fn ($p) => $p->where('created_by_user_id', $user->id))))
            ->open())
            ->limit(2)
            ->get();

        return view('livewire.staff.dashboard', [
            'pendingAuthorizations' => $user->hasRole('teacher') && count(DataAuthorization::current($user, $user)) < count(DataAuthorization::TYPES),
            'role' => $this->role,
            'sie' => $director ? LibraryItem::where('slot', 'sie')->first() : null,
            'monthMarks' => app(ResolveMonthEventMarksAction::class)->execute($user, $this->role),
            'video' => config("innovartec.desktop_videos.{$this->role}"),
            'links' => array_filter([
                'Rúbricas creadas' => $user->can('viewAny', Rubric::class) ? route('portal.rubrics') : null,
                'Crear rúbrica' => $user->can('create', Rubric::class) ? route('portal.rubrics.create') : null,
                'Evaluar estudiantes' => $user->can('submissions.evaluate') ? route('portal.evaluate') : null,
            ]),
            'teachers' => $director
                ? User::role('teacher')->where('is_active', true)->orderBy('name')->limit(3)->get()
                : collect(),
            'cycles' => Cycle::query()->with(['schoolGrades' => fn ($q) => $q->orderBy('level')])->orderBy('order')->get(),
            'threads' => $threads,
            'staffPosts' => $staffPosts,
            'projectUrl' => $projectUrl,
            'chats' => app(ListInboxAction::class)->execute($user)->take(3),
        ]);
    }
}
