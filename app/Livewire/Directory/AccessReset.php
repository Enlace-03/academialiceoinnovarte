<?php

declare(strict_types=1);

namespace App\Livewire\Directory;

use App\Models\User;
use App\Modules\Identity\Actions\ResetAccessAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * "Restablecer contraseña" de un perfil: confirma y muestra los datos una sola vez.
 * La contraseña queda en una propiedad protegida, así que no viaja en el estado.
 */
class AccessReset extends Component
{
    #[Locked]
    public string $subject = '';

    public bool $open = false;

    public string $who = '';

    protected ?array $access = null;

    public function mount(string $subject): void
    {
        $this->subject = $subject;
    }

    /** La propia persona del perfil y, si es estudiante, su acudiente principal. */
    private function targets(): array
    {
        $person = User::query()->where('uuid', $this->subject)->firstOrFail();
        $targets = ['propia' => $person];

        if ($person->hasRole('student') && ($guardian = $person->primaryGuardian())) {
            $targets['acudiente'] = $guardian;
        }

        return array_filter($targets, fn (User $t): bool => Gate::allows('resetPassword', $t));
    }

    #[On('reset-access')]
    public function show(): void
    {
        abort_if($this->targets() === [], 403);
        $this->who = (string) array_key_first($this->targets());
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->access = null;
    }

    public function confirm(): void
    {
        $target = $this->targets()[$this->who] ?? abort(403);
        $this->access = app(ResetAccessAction::class)->execute(auth()->user(), $target);
        $this->open = false;
    }

    public function render()
    {
        return view('livewire.directory.access-reset', [
            'targets' => $this->open ? $this->targets() : [],
            'access' => $this->access,
        ]);
    }
}
