<?php

declare(strict_types=1);

namespace App\Livewire\Library;

use App\Livewire\Library\Concerns\EditsLibraryItems;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibrarySlots;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** '/metas': un PDF por campo, ciclo y año. Solo directivos y docentes. */
class LearningGoals extends Component
{
    use EditsLibraryItems;

    #[Url]
    public string $q = '';

    #[Url(as: 'ciclo')]
    public string $cycle = '';

    #[Url(as: 'campo')]
    public string $topic = '';

    #[Url(as: 'anio')]
    public string $year = '';

    #[Locked]
    public bool $uploading = false;

    public function mount(): void
    {
        $this->authorizeGoals();
    }

    private function authorizeGoals(): void
    {
        abort_unless(auth()->user()->checkPermissionTo('library.upload'), 403);
    }

    public function filter(string $name, string $value): void
    {
        if (in_array($name, ['cycle', 'topic', 'year'], true)) {
            $this->{$name} = $value;
        }
    }

    public function openGoal(): void
    {
        abort_unless(auth()->user()->checkPermissionTo('library.official.manage'), 403);
        $this->closeLibraryWindows();
        $this->uploading = true;
    }

    public function closeGoal(): void
    {
        $this->uploading = false;
    }

    #[On('goal-saved')]
    public function onGoalSaved(string $message): void
    {
        $this->uploading = false;
        $this->notice = $message;
    }

    public function render()
    {
        $this->authorizeGoals();

        $cycles = Cycle::query()->with(['schoolGrades' => fn ($q) => $q->orderBy('level')])->orderBy('order')->get();
        $all = LibraryItem::query()->visibleTo(auth()->user())->where('section', 'meta')->with('cycle')->get();
        $search = mb_strtolower(trim($this->q));
        $cycleFilter = $cycles->firstWhere('order', (int) $this->cycle);
        $topics = config('library.topics');

        $goals = $all
            ->when($this->topic !== '', fn ($c) => $c->where('topic', $this->topic))
            ->when($this->year !== '', fn ($c) => $c->where('school_year', (int) $this->year))
            ->when($cycleFilter, fn ($c) => $c->filter(fn (LibraryItem $i) => $i->cycle_id === null || $i->cycle_id === $cycleFilter->id))
            ->when($search !== '', fn ($c) => $c->filter(fn (LibraryItem $i) => str_contains(mb_strtolower($i->title.' '.$i->description), $search)))
            ->sortBy([
                fn (LibraryItem $a, LibraryItem $b) => array_search($a->topic, array_keys($topics), true) <=> array_search($b->topic, array_keys($topics), true),
                fn (LibraryItem $a, LibraryItem $b) => $b->school_year <=> $a->school_year,
                fn (LibraryItem $a, LibraryItem $b) => ($a->cycle?->order ?? 0) <=> ($b->cycle?->order ?? 0),
            ])->values();

        $filtering = $search !== '' || $this->cycle !== '' || $this->topic !== '' || $this->year !== '';

        return view('livewire.library.learning-goals', [
            'topics' => $topics,
            'cycles' => $cycles,
            'years' => $all->pluck('school_year')->filter()->unique()->sortDesc()->values(),
            'goals' => $goals,
            'empty' => $filtering ? [] : array_diff(array_keys($topics), $all->pluck('topic')->all()),
        ])->layout('layouts.portal', ['maxWidth' => 'mx-auto max-w-[1440px]']);
    }
}
