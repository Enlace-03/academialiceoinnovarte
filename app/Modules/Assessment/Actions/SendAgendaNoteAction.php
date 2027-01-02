<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Actions;

use App\Models\User;
use App\Modules\Assessment\Events\AgendaNoteSent;
use App\Modules\Assessment\Models\Observation;
use App\Modules\Assessment\Support\AgendaNoteTypes;
use App\Modules\Community\Actions\StoreCommunityAttachmentsAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class SendAgendaNoteAction
{
    public const MAX_FILES = 4;

    /**
     * @param  array{type?: string, content?: string, recommendations?: ?string, files?: array<int, \Illuminate\Http\UploadedFile>, link?: ?string}  $data
     */
    public function execute(User $author, User $student, array $data): Observation
    {
        Gate::forUser($author)->authorize('send', [Observation::class, $student]);

        $clean = [
            'type' => (string) ($data['type'] ?? ''),
            'content' => trim((string) ($data['content'] ?? '')),
            'recommendations' => trim((string) ($data['recommendations'] ?? '')),
            'files' => array_values($data['files'] ?? []),
            'link' => trim((string) ($data['link'] ?? '')),
        ];
        $call = $clean['type'] === AgendaNoteTypes::CALL;

        Validator::make($clean, [
            'type' => ['required', Rule::in(array_keys(AgendaNoteTypes::ALL))],
            'content' => ['required', 'string', 'max:2000'],
            'recommendations' => [$call ? 'required' : 'nullable', 'string', 'max:2000'],
            'files' => ['array', 'max:'.self::MAX_FILES],
        ], [
            'type.required' => 'Elige el tipo de nota.',
            'content.required' => $call ? 'Cuenta qué pasó.' : 'Escribe el comentario.',
            'recommendations.required' => 'Escribe los compromisos y recomendaciones.',
            '*.max' => 'El texto puede tener máximo 2.000 caracteres.',
            'files.max' => 'Máximo 4 adjuntos.',
        ])->validate();

        $items = array_map(fn ($file) => [
            'type' => str_starts_with((string) $file->getMimeType(), 'image/') ? 'photo' : 'document',
            'file' => $file,
        ], $clean['files']);

        if ($clean['link'] !== '') {
            $items[] = ['type' => 'link', 'url' => $clean['link']];
        }

        $note = app(StoreCommunityAttachmentsAction::class)->within(
            fn (StoreCommunityAttachmentsAction $store) => DB::transaction(function () use ($author, $student, $clean, $items, $store): Observation {
                $note = Observation::create([
                    'student_id' => $student->id,
                    'teacher_id' => $author->id,
                    'school_grade_id' => $student->school_grade_id,
                    'type' => $clean['type'],
                    'content' => $clean['content'],
                    'recommendations' => $clean['recommendations'] !== '' ? $clean['recommendations'] : null,
                    'visible_to_parents' => true,
                    'shared_at' => now(),
                ]);
                $store->execute($note, $items);

                return $note;
            })
        );

        AgendaNoteSent::dispatch($note);

        return $note;
    }
}
