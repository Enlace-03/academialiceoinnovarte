<?php

declare(strict_types=1);

namespace App\Livewire\Parent;

use App\Models\User;
use App\Modules\Identity\Actions\RemoveStudentPhotoAction;
use App\Modules\Identity\Actions\UploadStudentPhotoAction;
use App\Modules\Project\Actions\ResolvePendingEvidencesForStudentAction;
use App\Modules\Project\Models\Project;
use App\Modules\Tracking\Actions\AggregateThinkingFieldProgressAction;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Escritorio del acudiente: un hijo a la vez, elegido por UUID en la URL. */
class ParentDashboard extends Component
{
    use WithFileUploads;

    #[Url(as: 'hijo')]
    public string $childUuid = '';

    /** @var array<int, TemporaryUploadedFile> indexado por student_id */
    public array $photoUploads = [];

    /**
     * La ValidationException de UploadStudentPhotoAction llega con la clave
     * 'photo', que ningún @error de la vista escucha: se remapea a la del
     * formulario para que el acudiente vea el mensaje.
     */
    public function uploadPhoto(int $childId): void
    {
        $child = $this->ownChild($childId);

        $this->validate(["photoUploads.{$childId}" => 'required|image|max:8192']);

        try {
            app(UploadStudentPhotoAction::class)->execute(auth()->user(), $child, $this->photoUploads[$childId]);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages([
                "photoUploads.{$childId}" => collect($e->errors())->flatten()->first(),
            ]);
        }

        unset($this->photoUploads[$childId]);
    }

    public function removePhoto(int $childId): void
    {
        app(RemoveStudentPhotoAction::class)->execute(auth()->user(), $this->ownChild($childId));
    }

    private function ownChild(int $childId): User
    {
        $child = User::findOrFail($childId);
        abort_unless(auth()->user()->isGuardianOf($child), 404);

        return $child;
    }

    public function render()
    {
        abort_unless(auth()->user()->hasRole('parent'), 403);

        $children = auth()->user()->children()->with('schoolGrade.cycle')->orderBy('name')->get();

        $child = $this->childUuid === '' ? $children->first() : $children->firstWhere('uuid', $this->childUuid);
        abort_if($this->childUuid !== '' && $child === null, 404);

        if ($child === null) {
            return view('livewire.parent.parent-dashboard', ['children' => $children, 'child' => null]);
        }

        $pending = app(ResolvePendingEvidencesForStudentAction::class);
        $upcoming = $pending->execute($child);
        $month = $pending->execute($child, now()->startOfMonth(), now()->endOfMonth());

        return view('livewire.parent.parent-dashboard', [
            'children' => $children,
            'child' => $child,
            'canManagePhoto' => ($child->schoolGrade?->cycle?->order ?? 99) <= 2,
            'upcoming' => $upcoming,
            'monthDates' => $month->map(fn (array $entry) => $entry['due_date']->toDateString())->all(),
            'projects' => Project::query()
                ->where('cycle_id', $child->schoolGrade?->cycle_id)
                ->where('status', 'published')
                ->with('createdBy:id,name')
                ->latest()
                ->limit(2)
                ->get(),
            'fields' => app(AggregateThinkingFieldProgressAction::class)->execute($child),
        ]);
    }
}
