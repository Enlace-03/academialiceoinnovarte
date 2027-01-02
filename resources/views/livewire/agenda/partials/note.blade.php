@php
    use App\Modules\Assessment\Support\AgendaNoteTypes;
    use App\Modules\Assessment\Support\AgendaPresentation;

    $isStudent = $me->hasRole('student');
    $title = match (true) {
        $open->isCall() => 'Llamado de atención',
        $isStudent => 'Nota de tu docente',
        $me->hasRole('parent') => 'Nota sobre '.$open->student->name,
        default => 'Nota para '.$open->student->name,
    };
    $own = $open->reads->firstWhere('user_id', $me->id);
    $links = $open->attachments;
    $alsoTo = $isStudent
        ? ($open->student->guardians->isEmpty() ? '' : ' También le llegó a tu acudiente.')
        : ' También le llegó al estudiante.';
@endphp
@if ($withdrawing)
    <x-portal.confirm title="Retirar nota" :subject="$open->student->name" :kind="AgendaNoteTypes::ALL[$open->type]['label']"
        message="El estudiante y su acudiente dejarán de verla." confirm="withdraw" cancel="cancelWithdraw" confirm-label="Retirar" />
@else
    <x-portal.modal :title="$title" icon="agenda" close="$wire.close()" wire:key="nota-{{ $open->uuid }}">
        <p class="flex flex-wrap gap-2">
            <span class="{{ $chip }} {{ AgendaNoteTypes::ALL[$open->type]['chip'] }}">{{ AgendaNoteTypes::ALL[$open->type]['label'] }}</span>
            @if (! $family && $open->schoolGrade)
                <span class="{{ $chip }} bg-innov-blue-soft">{{ $open->schoolGrade->name }}</span>
            @endif
            <span class="{{ $chip }} bg-innov-blue-soft">{{ AgendaPresentation::date($open->shared_at) }}</span>
        </p>
        <div>
            <h3 class="font-extrabold">{{ $open->isCall() ? '¿Qué pasó?' : 'Comentario' }}</h3>
            <p class="whitespace-pre-line font-medium [overflow-wrap:anywhere]">{{ $open->content }}</p>
        </div>
        @if ($open->recommendations)
            <div>
                <h3 class="font-extrabold">{{ $open->isCall() ? 'Compromisos y recomendaciones' : 'Recomendaciones' }}</h3>
                <p class="whitespace-pre-line font-medium [overflow-wrap:anywhere]">{{ $open->recommendations }}</p>
            </div>
        @endif
        <x-portal.community-attachments :attachments="$links" />

        @if ($family)
            <div>
                <h3 class="font-extrabold">Enviado por</h3>
                <p class="font-medium">{{ $open->teacher->name }}.{{ $alsoTo }}</p>
            </div>
        @else
            <div>
                <h3 class="font-extrabold">Quién la ha leído</h3>
                <ul class="font-medium">
                    @foreach (collect([['Estudiante', $open->student]])->concat($open->student->guardians->map(fn ($g) => [\App\Modules\Identity\Models\ParentStudent::RELATIONSHIP_OPTIONS[$g->pivot->relationship] ?? 'Acudiente', $g])) as [$who, $person])
                        @php $read = $open->reads->firstWhere('user_id', $person->id); @endphp
                        <li>{{ $who }} · {{ $person->name }}:
                            @if (! $read) sin leer
                            @elseif ($read->confirmed_at) confirmada el {{ AgendaPresentation::date($read->confirmed_at) }}
                            @else leída el {{ AgendaPresentation::date($read->read_at) }}
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($open->student->guardians->isEmpty())
                    <p class="text-sm font-medium text-innov-muted">Este estudiante no tiene acudiente registrado.</p>
                @endif
            </div>
        @endif

        @if ($family && $open->isCall() && $own?->confirmed_at)
            <p class="rounded-[10px] border border-innov-purple bg-innov-purple-soft px-4 py-3 font-medium">Lo confirmaste el {{ AgendaPresentation::date($own->confirmed_at) }}.</p>
        @endif

        <div class="flex flex-wrap justify-end gap-3">
            @if ($canWithdraw)
                <x-portal.button variant="danger-outline" size="md" wire:click="askWithdraw" class="mr-auto max-sm:min-h-11">Retirar nota</x-portal.button>
            @endif
            @if ($writeTo)
                <x-portal.button variant="secondary" size="md" :href="route('portal.chat', ['con' => $writeTo->uuid])" class="max-sm:min-h-11">{{ $family ? 'Escribir al docente' : 'Escribir al acudiente' }}</x-portal.button>
            @endif
            @if ($family && $open->isCall() && ! $own?->confirmed_at)
                <x-portal.button size="md" wire:click="confirm" wire:loading.attr="disabled" class="max-sm:min-h-11">Confirmar que lo leí</x-portal.button>
            @else
                <x-portal.button size="md" wire:click="close" class="max-sm:min-h-11">Listo</x-portal.button>
            @endif
        </div>
    </x-portal.modal>
@endif
