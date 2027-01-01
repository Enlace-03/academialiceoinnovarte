{{--
    Documento de retroalimentación del docente (EvaluationAttachment). Sección
    aparte, junto al comentario de texto de la evaluación -- nunca dentro de
    la lista de adjuntos de la entrega (esos son evidencia del estudiante).
    La ruta autoriza con EvaluationAttachmentPolicy::view().
--}}
{{-- $preview en false para /academia, que no carga el visor del portal. --}}
@props(['attachment' => null, 'preview' => true])

@if ($attachment)
    <div class="mt-2 text-sm">
        <span class="text-gray-500">Documento del docente:</span>
        <x-portal.file-preview :url="route('evaluations.attachments.show', $attachment)" :name="$attachment->original_filename ?? 'Documento'" :file="$attachment->file_path" :kind="$preview ? null : 'file'" class="font-extrabold text-innov-purple hover:underline">
            {{ $attachment->original_filename ?? 'Documento' }}
        </x-portal.file-preview>
    </div>
@endif
