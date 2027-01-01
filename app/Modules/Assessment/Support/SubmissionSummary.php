<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Support;

use App\Modules\Assessment\Models\Submission;

/** "1 texto, 2 archivos y 1 link". */
final class SubmissionSummary
{
    public const ATTACHMENT_LABELS = ['photo' => 'Foto', 'document' => 'Archivo'];

    /** @param list<string> $types 'Archivo', 'Foto', 'Video' o 'Link' */
    public static function text(bool $hasText, array $types): string
    {
        $counts = array_count_values($types);
        $parts = $hasText ? ['1 texto'] : [];

        foreach (['Archivo' => 'archivo', 'Foto' => 'foto', 'Video' => 'video', 'Link' => 'link'] as $type => $word) {
            if ($n = $counts[$type] ?? 0) {
                $parts[] = $n.' '.$word.($n === 1 ? '' : 's');
            }
        }

        $last = array_pop($parts);

        return $parts === [] ? (string) $last : implode(', ', $parts).' y '.$last;
    }

    /** @return list<string> */
    public static function typesOf(Submission $submission): array
    {
        return $submission->attachments->map(fn ($a): string => $a->type === 'link'
            ? ($a->is_youtube ? 'Video' : 'Link')
            : self::ATTACHMENT_LABELS[$a->type])->values()->all();
    }

    public static function for(Submission $submission): string
    {
        return self::text(filled($submission->text_content), self::typesOf($submission));
    }
}
