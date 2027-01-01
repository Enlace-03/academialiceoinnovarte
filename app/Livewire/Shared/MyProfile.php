<?php

declare(strict_types=1);

namespace App\Livewire\Shared;

use App\Modules\Identity\Actions\ChangeOwnPasswordAction;
use App\Modules\Identity\Actions\RecordAuthorizationsAction;
use App\Modules\Identity\Actions\UpdateOwnPhotoAction;
use App\Modules\Identity\Actions\UpdateOwnTeacherProfileAction;
use App\Modules\Identity\Models\DataAuthorization;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Mi perfil. El nombre y el rol son datos de matrícula (solo los cambia
 * administración) y el correo no se muestra. Con una sesión entregada no se
 * puede tocar ni la foto ni la contraseña (403), no solo se ocultan.
 */
#[Layout('layouts.portal')]
class MyProfile extends Component
{
    use WithFileUploads;

    /** Ventana abierta: '', 'foto' o 'clave'. */
    #[Url(as: 'ventana')]
    public string $dialog = '';

    public $photo = null;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public bool $saved = false;

    public string $title = '';

    public string $bio = '';

    /** @var array<string, string> tipo => 'si' | 'no' */
    public array $authorizations = [];

    public ?string $notice = null;

    public function mount(): void
    {
        $this->fillTeacherForm();
    }

    private function blockDeliveredSession(): void
    {
        abort_if(session('active_grant_id') !== null, 403);
    }

    public function saveTeacherProfile(): void
    {
        $this->blockDeliveredSession();
        $this->validate(['title' => ['nullable', 'string', 'max:150'], 'bio' => ['nullable', 'string', 'max:1000']], [], ['title' => 'título', 'bio' => 'descripción']);

        app(UpdateOwnTeacherProfileAction::class)->execute(auth()->user(), $this->title, $this->bio);
        $this->notice = 'Tu perfil se actualizó.';
    }

    public function saveAuthorizations(): void
    {
        $this->blockDeliveredSession();
        $this->validate(['authorizations' => ['array'], 'authorizations.*' => ['in:si,no']]);

        $user = auth()->user();
        app(RecordAuthorizationsAction::class)->execute($user, $user, array_map(fn (string $v) => $v === 'si', $this->authorizations), $user);
        $this->notice = 'Tus autorizaciones se guardaron.';
    }

    private function fillTeacherForm(): void
    {
        $user = auth()->user();

        if (! $user->hasRole('teacher')) {
            return;
        }

        $this->title = (string) $user->teacherProfile?->title;
        $this->bio = (string) $user->teacherProfile?->bio;
        $this->authorizations = array_map(fn ($row) => $row->granted ? 'si' : 'no', DataAuthorization::current($user, $user));
    }

    public function open(string $dialog): void
    {
        $this->blockDeliveredSession();
        $this->resetValidation();
        $this->reset('photo', 'currentPassword', 'newPassword', 'newPassword_confirmation', 'saved');
        $this->dialog = in_array($dialog, ['foto', 'clave'], true) ? $dialog : '';
    }

    public function close(): void
    {
        // Con contraseña temporal la ventana no se puede cerrar.
        if (auth()->user()->hasTemporaryPassword()) {
            return;
        }

        $this->resetValidation();
        $this->reset('dialog', 'photo', 'currentPassword', 'newPassword', 'newPassword_confirmation');
    }

    public function savePhoto(): void
    {
        $this->blockDeliveredSession();
        $this->validate(['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:8192'], attributes: ['photo' => 'foto']);

        app(UpdateOwnPhotoAction::class)->execute(auth()->user(), $this->photo);

        // Recarga completa: la foto también está en la cabecera, fuera del componente.
        $this->redirect(route('profile.show'));
    }

    public function removePhoto(): void
    {
        $this->blockDeliveredSession();
        app(UpdateOwnPhotoAction::class)->remove(auth()->user());
        $this->redirect(route('profile.show'));
    }

    public function changePassword(): void
    {
        $this->blockDeliveredSession();

        $key = 'change-password:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'currentPassword' => 'Demasiados intentos. Espera '.RateLimiter::availableIn($key).' segundos.',
            ]);
        }

        RateLimiter::hit($key, 60);

        $this->validate(
            [
                'currentPassword' => 'required',
                'newPassword' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            ],
            [
                'newPassword.confirmed' => 'Las contraseñas no coinciden.',
                'newPassword.min' => 'Usa al menos 8 caracteres.',
                'newPassword.password.letters' => 'Incluye al menos una letra.',
                'newPassword.password.numbers' => 'Incluye al menos un número.',
                'required' => 'Este campo es obligatorio.',
            ],
        );

        app(ChangeOwnPasswordAction::class)->execute(auth()->user(), $this->currentPassword, $this->newPassword);

        // Ya no es temporal: close() la puede cerrar.
        $this->close();
        $this->saved = true;
    }

    public function render()
    {
        $user = auth()->user()->load('schoolGrade.cycle', 'children');
        $mustChange = $user->hasTemporaryPassword() && session('active_grant_id') === null;

        if ($mustChange) {
            $this->dialog = 'clave';
        }

        $role = match (true) {
            $user->hasRole('student') => 'Estudiante',
            $user->hasRole('parent') => 'Acudiente',
            $user->hasRole('rector') => 'Rectoría',
            $user->hasRole('coordinator') => 'Coordinación',
            $user->hasRole('teacher') => 'Docente',
            default => 'Personal',
        };

        return view('livewire.shared.my-profile', [
            'user' => $user,
            'role' => $role,
            'delivered' => session('active_grant_id') !== null,
            'mustChange' => $mustChange,
            'canPhoto' => $user->can('updateOwnPhoto', $user),
        ]);
    }
}
