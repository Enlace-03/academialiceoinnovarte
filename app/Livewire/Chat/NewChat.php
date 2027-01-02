<?php

declare(strict_types=1);

namespace App\Livewire\Chat;

use App\Models\User;
use App\Modules\Community\Actions\StartConversationAction;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Support\ContactDirectory;
use App\Modules\Community\Support\GroupChats;
use App\Modules\Community\Support\PersonLabel;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use App\Modules\Shared\Support\PortalNavigation;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

/** Ventana "Nuevo chat". Toda búsqueda parte de ContactDirectory::contacts(). */
class NewChat extends Component
{
    public const KINDS = [
        'teacher' => ['students' => 'Estudiantes', 'parents' => 'Acudientes', 'directors' => 'Directivos', 'groups' => 'Grupos'],
        'director' => ['teachers' => 'Docentes', 'parents' => 'Familias', 'groups' => 'Grupos'],
        'parent' => ['teachers' => 'Docentes', 'directors' => 'Directivos'],
        'student' => ['teachers' => 'Docentes'],
    ];

    private const LIMIT = 20;

    public bool $open = false;

    public string $kind = '';

    public string $search = '';

    public string $grade = '';

    public string $field = '';

    public string $cycle = '';

    public string $person = '';

    public string $message = '';

    /** $con: uuid de una persona ya elegida (botón "Escribir" de su perfil). */
    public function mount(string $con = ''): void
    {
        if ($con !== '') {
            $this->openFor($con);
        }
    }

    #[On('new-chat')]
    public function show(): void
    {
        $this->reset();
        $this->kind = (string) array_key_first($this->kinds());
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->resetErrorBag();
    }

    public function choose(string $kind): void
    {
        abort_unless(array_key_exists($kind, $this->kinds()), 403);

        $this->kind = $kind;
        $this->reset('search', 'grade', 'field', 'cycle', 'person');
        $this->resetErrorBag();
    }

    public function start()
    {
        $this->validate(
            ['person' => ['required'], 'message' => ['required', 'string', 'max:2000']],
            ['person.required' => 'Elige a quién le quieres escribir.', 'message.required' => 'Escribe un mensaje.'],
        );

        $other = User::where('uuid', $this->person)->firstOrFail();
        abort_unless(app(ContactDirectory::class)->canTalk(auth()->user(), $other), 403);

        $throttle = 'chat-send:'.auth()->id();

        if (RateLimiter::tooManyAttempts($throttle, 15)) {
            throw ValidationException::withMessages(['message' => 'Estás enviando mensajes muy rápido. Espera un momento e inténtalo de nuevo.']);
        }

        RateLimiter::hit($throttle, 60);

        $conversation = app(StartConversationAction::class)->execute(auth()->user(), $other, ['content' => $this->message]);

        return $this->redirectRoute('portal.chat.show', ['persona', $conversation->uuid], navigate: true);
    }

    private function openFor(string $uuid): void
    {
        $me = auth()->user();
        $other = User::where('uuid', $uuid)->first();

        if ($other === null || ! app(ContactDirectory::class)->canTalk($me, $other)) {
            return;
        }

        $existing = DirectConversation::query()->of($me)
            ->where(fn ($q) => $q->where('user_one_id', $other->id)->orWhere('user_two_id', $other->id))
            ->first();

        if ($existing !== null) {
            $this->redirectRoute('portal.chat.show', ['persona', $existing->uuid], navigate: true);

            return;
        }

        foreach (array_keys($this->kinds()) as $kind) {
            if ($kind !== 'groups' && app(ContactDirectory::class)->contacts($me, $kind)->whereKey($other->id)->exists()) {
                $this->kind = $kind;
                $this->person = $other->uuid;
                $this->search = $other->name;
                $this->open = true;

                return;
            }
        }
    }

    /** @return array<string, string> */
    private function kinds(): array
    {
        return self::KINDS[app(PortalNavigation::class)->roleKey(auth()->user())] ?? [];
    }

    private function people()
    {
        $directory = app(ContactDirectory::class);
        $staff = auth()->user()->isStaff();
        $grade = ctype_digit($this->grade) && $staff ? (int) $this->grade : null;

        return $directory->contacts(auth()->user(), $this->kind)
            ->when(trim($this->search) !== '', fn ($q) => $q->where('users.name', 'like', '%'.addcslashes(trim($this->search), '%_\\').'%'))
            ->when($grade !== null, fn ($q) => match ($this->kind) {
                'students' => $q->where('users.school_grade_id', $grade),
                'parents' => $q->whereHas('children', fn ($c) => $c->where('school_grade_id', $grade)),
                'teachers' => $q->whereHas('gradeAssignments', fn ($a) => $a->current()->where('school_grade_id', $grade)),
                default => $q,
            })
            ->when(! $staff && ctype_digit($this->field) && $this->kind === 'teachers',
                fn ($q) => $q->whereHas('teacherProfile', fn ($p) => $p->where('thinking_field_id', (int) $this->field)))
            ->with(['roles', 'schoolGrade', 'teacherProfile.thinkingField', 'children'])
            ->orderBy('users.name')
            ->limit(self::LIMIT)
            ->get();
    }

    public function render()
    {
        if (! $this->open) {
            return view('livewire.chat.new-chat');
        }

        $user = auth()->user();
        $data = ['kinds' => $this->kinds()];

        if ($this->kind === 'groups') {
            $rooms = GroupChats::rooms($user);
            $cycle = ctype_digit($this->cycle) ? (int) $this->cycle : null;
            $data['rooms'] = collect()
                ->concat($rooms['grade']->when($cycle, fn ($c) => $c->where('cycle_id', $cycle))
                    ->map(fn (SchoolGrade $g) => ['url' => route('portal.chat.show', ['grado', $g->level]), 'name' => $g->name]))
                ->concat($rooms['cycle']->when($cycle, fn ($c) => $c->where('cycle_id', $cycle))
                    ->map(fn ($g) => ['url' => route('portal.chat.show', ['ciclo', $g->uuid]), 'name' => 'Ciclo '.($g->cycle?->name ?? $g->name)]));
            $data['cycles'] = Cycle::query()->orderBy('order')->pluck('name', 'id');
        } else {
            $staff = $user->isStaff();
            $data['people'] = $this->people()->map(fn (User $p) => ['uuid' => $p->uuid, 'model' => $p, 'detail' => PersonLabel::for($p)]);
            $data['grades'] = $staff && $this->kind !== 'directors' ? SchoolGrade::query()->where('is_active', true)->orderBy('level')->pluck('name', 'id') : null;
            $data['fields'] = ! $staff && $this->kind === 'teachers' ? ThinkingField::query()->orderBy('name')->pluck('name', 'id') : null;
        }

        return view('livewire.chat.new-chat', $data);
    }
}
