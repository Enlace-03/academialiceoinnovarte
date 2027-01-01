<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Filament\Academic\Resources\Projects\ProjectResource;
use App\Livewire\Library\Concerns\EditsLibraryItems;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Library\Actions\ResolveVisibleResourceSectionsAction;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibrarySlots;
use App\Modules\Shared\Support\PortalNavigation;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** '/recursos/{abp|talleres|catedra}': los PDF por ciclo. */
class CycleResources extends Component
{
    use EditsLibraryItems;

    #[Locked]
    public string $page;

    public function mount(string $seccion): void
    {
        Gate::authorize('viewAny', LibraryItem::class);
        abort_unless(array_key_exists($seccion, ResolveVisibleResourceSectionsAction::SECTIONS), 404);
        $this->page = $seccion;
    }

    public function render()
    {
        Gate::authorize('viewAny', LibraryItem::class);

        $user = auth()->user();
        $section = ResolveVisibleResourceSectionsAction::SECTIONS[$this->page]['section'];
        $items = LibraryItem::query()->visibleTo($user)->where('section', $section)->latest()->latest('id')->with('createdBy.schoolGrade')->get();
        $navigation = app(PortalNavigation::class);

        $cycles = Cycle::query()->with(['schoolGrades' => fn ($q) => $q->orderBy('level')])->orderBy('order')->get()
            ->map(function (Cycle $cycle) use ($section, $items): array {
                $count = $section === 'catedra' ? $cycle->order : config("library.counts.{$section}");
                $buttons = [];

                for ($n = 1; $n <= $count; $n++) {
                    $slot = match ($section) {
                        'abp' => LibrarySlots::abp($cycle->order, $n),
                        'taller' => LibrarySlots::taller($cycle->order, $n),
                        default => LibrarySlots::catedra($n),
                    };
                    $buttons[$n] = ['slot' => $slot, 'item' => $items->firstWhere('slot', $slot)];
                }

                return ['cycle' => $cycle, 'buttons' => $buttons];
            });

        return view('livewire.library.cycle-resources', [
            'section' => $section,
            'heading' => ResolveVisibleResourceSectionsAction::SECTIONS[$this->page]['label'],
            'cycles' => $cycles,
            'more' => $items->whereNull('slot')->where('status', LibraryItem::PUBLISHED),
            'projectLinks' => $section === 'abp' ? array_filter([
                'Proyectos creados' => $navigation->academicUrl(ProjectResource::class),
                'Crear proyecto' => ProjectResource::canCreate() ? $navigation->academicUrl(ProjectResource::class, 'create') : null,
            ]) : [],
            'toDelete' => $this->itemToDelete(),
            'official' => $this->official,
        ])->layout('layouts.portal', ['maxWidth' => 'max-w-[1010px]']);
    }
}
