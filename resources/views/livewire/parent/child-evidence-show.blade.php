<div>
    <a href="{{ route('parent.child.project.show', ['child' => $child, 'project' => $project]) }}" wire:navigate class="text-sm text-innov-purple hover:underline">
        &larr; {{ $project->title }}
    </a>

    <h1 class="text-xl font-extrabold mt-2">
        {{ \App\Modules\Project\Models\ExpectedEvidence::TYPES[$evidence->type] ?? $evidence->type }}
    </h1>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        {{-- Columna izquierda: instrucciones + rúbrica (solo lectura) --}}
        <div class="rounded-[10px] border border-innov-ink bg-white p-5 space-y-4">
            <div>
                <h2 class="font-semibold text-innov-purple">{{ $project->structure === 'libre' ? $evidence->description : $evidence->phase->name }}</h2>
                @if ($evidence->phase->description)
                    <p class="text-sm text-gray-600 mt-1">{{ $evidence->phase->description }}</p>
                @endif
            </div>

            <div>
                <h3 class="text-xs font-semibold uppercase text-gray-400">Qué se espera entregar</h3>
                <p class="text-sm text-gray-700 mt-1">{{ $evidence->description }}</p>
            </div>

            @if ($evidence->rubric)
                <div>
                    <h3 class="text-xs font-semibold uppercase text-gray-400 mb-2">Rúbrica: {{ $evidence->rubric->name }}</h3>
                    <x-rubric-criteria-table :criteria="$evidence->rubric->criteria" :results-by-criterion="$resultsByCriterion" />
                </div>
            @endif
        </div>

        {{-- Columna derecha: estado + adjuntos ya entregados, solo lectura --}}
        <div class="rounded-[10px] border border-innov-ink bg-white p-5">
            @if ($evidenceState['status'] === 'evaluada')
                <div class="mb-4">
                    <x-portal.level-chip :level="$evidenceState['level']" />
                    @if ($evidenceState['feedback'])
                        <p class="text-sm text-gray-600 mt-2 italic">"{{ $evidenceState['feedback'] }}"</p>
                    @endif
                    <x-evaluation-feedback-document :attachment="$evidenceState['feedback_attachment'] ?? null" />
                </div>
            @elseif ($evidenceState['status'] === 'devuelta')
                <div class="mb-4">
                    <x-portal.status-chip tone="orange">Devuelto para corregir</x-portal.status-chip>
                    @if ($evidenceState['feedback'])
                        <p class="text-sm text-gray-600 mt-2 italic">"{{ $evidenceState['feedback'] }}"</p>
                    @endif
                    <x-evaluation-feedback-document :attachment="$evidenceState['feedback_attachment'] ?? null" />
                </div>
            @elseif ($evidenceState['status'] === 'entregada')
                <x-portal.status-chip tone="green" class="mb-4 inline-block">Entregada — en espera de evaluación</x-portal.status-chip>
            @endif

            @if ($submission)
                <div class="space-y-2">
                    @if ($submission->text_content)
                        <p class="text-sm text-gray-700">{{ $submission->text_content }}</p>
                    @endif

                    @foreach ($submission->attachments as $attachment)
                        <div class="border border-innov-line rounded p-2 text-sm">
                            @if ($attachment->type === 'photo')
                                @if ($attachment->isImage())
                                    <a href="{{ route('submissions.attachments.show', $attachment) }}" target="_blank" rel="noopener noreferrer">
                                        <img src="{{ route('submissions.attachments.show', $attachment) }}" alt="{{ $attachment->original_filename }}" class="max-h-40 rounded">
                                    </a>
                                @else
                                    <a href="{{ route('submissions.attachments.show', $attachment) }}" target="_blank" rel="noopener noreferrer" class="text-innov-purple hover:underline">
                                        📎 {{ $attachment->original_filename ?? 'Archivo' }}
                                    </a>
                                @endif
                            @elseif ($attachment->type === 'document')
                                <a href="{{ route('submissions.attachments.show', $attachment) }}" target="_blank" rel="noopener noreferrer" class="text-innov-purple hover:underline">
                                    📄 {{ $attachment->original_filename ?? 'Documento' }}
                                </a>
                            @else
                                <x-youtube-embed :url="$attachment->url" />
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">{{ $child->name }} todavía no ha entregado esta evidencia.</p>
            @endif
        </div>
    </div>
</div>
