<?php

declare(strict_types=1);

namespace App\Modules\Community\Actions;

use App\Models\User;
use App\Modules\Community\Models\ChatMessage;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Models\PrivateChatMessage;
use App\Modules\Community\Models\PrivateChatThread;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Support\ContactDirectory;
use App\Modules\Community\Support\GroupChats;
use App\Modules\Community\Support\PersonLabel;
use App\Modules\Community\Support\StaffPostAudience;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Las conversaciones de una persona, de las tres fuentes, con el último mensaje
 * y los no leídos. Hace la misma cantidad de consultas tenga 3 o 300.
 *
 * Cada fila: type (persona|proyecto|ciclo|grado), key, name, detail, preview,
 * at, unread, pinned, person (User|null), kinds (para los filtros).
 */
final class ListInboxAction
{
    public const FILTERS = [
        'teacher' => ['' => 'Todos', 'estudiantes' => 'Estudiantes', 'acudientes' => 'Acudientes', 'grupos' => 'Grupos', 'directivos' => 'Directivos'],
        'director' => ['' => 'Todos', 'familias' => 'Familias', 'docentes' => 'Docentes', 'anuncios' => 'Anuncios'],
    ];

    public function execute(User $user, string $filter = '', string $search = ''): Collection
    {
        $rows = $filter === 'anuncios' && $user->checkPermissionTo('staff_posts.manage')
            ? $this->notices()
            : $this->direct($user)->concat($this->projects($user))->concat($this->rooms($user));

        $kind = ['estudiantes' => 'student', 'acudientes' => 'parent', 'familias' => 'parent', 'grupos' => 'group', 'directivos' => 'director', 'docentes' => 'teacher'][$filter] ?? null;
        $needle = mb_strtolower(trim($search));

        return $rows
            ->when($kind !== null, fn (Collection $all) => $all->filter(fn (array $row) => in_array($kind, $row['kinds'], true)))
            ->when($needle !== '', fn (Collection $all) => $all->filter(fn (array $row) => str_contains(mb_strtolower($row['name']), $needle)))
            ->sortByDesc(fn (array $row) => [$row['pinned'], $row['at']?->getTimestamp() ?? 0])
            ->values();
    }

    /** Los avisos publicados; cada uno abre su detalle de siempre. */
    private function notices(): Collection
    {
        return StaffPost::query()->where('type', 'aviso')->latest('id')->limit(200)->get()
            ->map(fn (StaffPost $post): array => [
                'type' => 'anuncio',
                'key' => $post->uuid,
                'url' => route('portal.staff-posts.show', $post),
                'name' => $post->title,
                'detail' => 'Para: '.StaffPostAudience::label($post),
                'preview' => $post->message,
                'at' => $post->created_at,
                'unread' => 0,
                'pinned' => 0,
                'person' => null,
                'kinds' => [],
            ]);
    }

    public function unreadTotal(User $user): int
    {
        return (int) $this->execute($user)->sum('unread');
    }

    private function direct(User $user): Collection
    {
        $with = fn (string $side) => ["{$side}.roles", "{$side}.schoolGrade", "{$side}.teacherProfile.thinkingField", "{$side}.children"];
        $conversations = DirectConversation::query()->of($user)
            ->with([...$with('userOne'), ...$with('userTwo'), 'lastMessage.attachments'])
            ->get();
        $unread = $this->unread($user, 'direct_messages', 'direct_conversation_id', 'direct_conversation', $conversations->modelKeys());
        $directors = $user->hasRole('student') || $user->hasRole('parent') ? $this->directorIds($user) : [];

        return $conversations->map(function (DirectConversation $conversation) use ($user, $unread, $directors): array {
            $person = $conversation->other($user);
            $last = $conversation->lastMessage;

            return [
                'type' => 'persona',
                'key' => $conversation->uuid,
                'name' => $person->name,
                'detail' => PersonLabel::for($person, $directors),
                'preview' => $this->preview($last, $user),
                'at' => $last?->created_at,
                'unread' => $unread[$conversation->id] ?? 0,
                'pinned' => 0,
                'person' => $person,
                'kinds' => array_values(array_filter([
                    $person->hasRole('student') ? 'student' : null,
                    $person->hasRole('parent') ? 'parent' : null,
                    $person->hasRole('teacher') ? 'teacher' : null,
                    $person->hasAnyRole(ContactDirectory::DIRECTOR_ROLES) ? 'director' : null,
                ])),
            ];
        });
    }

    /** Los chats de proyecto en los que participa. La supervisión va aparte. */
    private function projects(User $user): Collection
    {
        if ($user->hasRole('parent') && ! $user->isStaff()) {
            return collect();
        }

        $threads = PrivateChatThread::query()
            ->where(fn (Builder $q) => $q
                ->where('student_id', $user->id)
                ->orWhereHas('team.users', fn (Builder $members) => $members->whereKey($user->id))
                ->orWhereHas('project', fn (Builder $project) => $project->where('created_by_user_id', $user->id)))
            ->whereHas('project')
            ->with(['project:id,uuid,title', 'student', 'team', 'lastMessage.attachments'])
            ->get();
        $unread = $this->unread($user, 'private_chat_messages', 'thread_id', 'private_chat_thread', $threads->modelKeys());

        return $threads->map(function (PrivateChatThread $thread) use ($user, $unread): array {
            $team = $thread->type === 'team';
            $own = $thread->student_id === $user->id;
            $last = $thread->lastMessage;

            return [
                'type' => 'proyecto',
                'key' => $thread->uuid,
                'name' => match (true) {
                    $team => 'Equipo: '.($thread->team?->name ?? $thread->project->title),
                    $own => 'Proyecto: '.$thread->project->title,
                    default => $thread->student?->name ?? 'Estudiante',
                },
                'detail' => 'Proyecto: '.$thread->project->title,
                'preview' => $this->preview($last, $user),
                'at' => $last?->created_at,
                'unread' => $unread[$thread->id] ?? 0,
                'pinned' => 0,
                'person' => $team || $own ? null : $thread->student,
                'kinds' => $team ? ['group'] : ['student'],
            ];
        });
    }

    private function rooms(User $user): Collection
    {
        $rooms = GroupChats::rooms($user);
        $student = $user->hasRole('student');
        $member = $student || $user->hasRole('teacher');
        $rows = collect();

        foreach (['grade' => ['school_grade_id', 'chat_grade', 'grado'], 'cycle' => ['group_id', 'chat_group', 'ciclo']] as $kind => [$column, $morph, $type]) {
            $ids = $rooms[$kind]->modelKeys();

            if ($ids === []) {
                continue;
            }

            $last = ChatMessage::query()
                ->whereIn('id', ChatMessage::query()->selectRaw('max(id)')->whereIn($column, $ids)->where('is_hidden', false)->groupBy($column))
                ->with('attachments')
                ->get()->keyBy($column);
            $unread = $this->unread($user, 'chat_messages', $column, $morph, $ids);
            $students = User::query()->where('is_active', true)->role('student')->whereIn($column, $ids)
                ->groupBy($column)->selectRaw("{$column} as room, count(*) as total")->pluck('total', 'room');

            foreach ($rooms[$kind] as $room) {
                $message = $last->get($room->id);

                // Quien solo modera ve los chats donde ya se escribió.
                if ($message === null && ! $member) {
                    continue;
                }

                $count = (int) ($students[$room->id] ?? 0);

                $rows->push([
                    'type' => $type,
                    'key' => $kind === 'grade' ? (string) $room->level : $room->uuid,
                    'name' => $kind === 'grade' ? $room->name : 'Ciclo '.($room->cycle?->name ?? $room->name),
                    'detail' => 'Grupo · '.$count.($count === 1 ? ' estudiante' : ' estudiantes'),
                    'preview' => $this->preview($message, $user),
                    'at' => $message?->created_at,
                    'unread' => $member ? ($unread[$room->id] ?? 0) : 0,
                    'pinned' => $student ? ($kind === 'grade' ? 2 : 1) : 0,
                    'person' => null,
                    'kinds' => ['group'],
                ]);
            }
        }

        return $rows;
    }

    private function preview(mixed $message, User $user): string
    {
        if ($message === null) {
            return '';
        }

        $text = (string) $message->content;

        if ($text === '') {
            $text = $message->attachments->first()?->type === 'photo' ? 'Foto' : 'Archivo';
        }

        return ($message->user_id === $user->id ? 'Tú: ' : '').$text;
    }

    /**
     * Mensajes ajenos y visibles posteriores a lo último leído. Sin registro de
     * lectura, cuenta solo lo escrito desde config('innovartec.chat_unread_since').
     *
     * @return array<int, int>  id del chat => cantidad
     */
    private function unread(User $user, string $table, string $column, string $morph, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $since = config('innovartec.chat_unread_since');

        return DB::table("{$table} as m")
            ->leftJoin('chat_reads as r', fn ($join) => $join->on('r.readable_id', '=', "m.{$column}")
                ->where('r.readable_type', $morph)->where('r.user_id', $user->id))
            ->whereIn("m.{$column}", $ids)
            ->where('m.user_id', '!=', $user->id)
            ->where('m.is_hidden', false)
            ->where(fn ($q) => $q
                ->where(fn ($new) => $new->whereNull('r.id')->when($since, fn ($w) => $w->where('m.created_at', '>=', Carbon::parse($since))))
                ->orWhereColumn('m.id', '>', 'r.last_read_id'))
            ->groupBy("m.{$column}")
            ->selectRaw("m.{$column} as chat, count(*) as total")
            ->pluck('total', 'chat')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /** @return array<int, int> Directores de grupo del estudiante o de sus hijos. */
    private function directorIds(User $user): array
    {
        $grades = $user->hasRole('parent')
            ? $user->children()->active()->pluck('school_grade_id')->filter()->all()
            : array_filter([$user->school_grade_id]);

        return TeacherGradeAssignment::query()->current()->whereIn('school_grade_id', $grades)
            ->where('is_director', true)->pluck('user_id')->map(fn ($id) => (int) $id)->all();
    }
}
