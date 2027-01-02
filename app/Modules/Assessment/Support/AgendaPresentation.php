<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Support;

use App\Models\User;
use App\Modules\Assessment\Models\Observation;
use Carbon\CarbonInterface;

/** Estado de lectura y fechas de una nota, según quién mira. Espera 'reads' cargada. */
final class AgendaPresentation
{
    /**
     * La familia ve solo lo suyo: nunca si el otro acudiente la leyó. El personal
     * ve lo de los acudientes, o lo del estudiante si no tiene ninguno.
     *
     * @return array{label: string, pending: bool}
     */
    public static function status(Observation $note, User $viewer): array
    {
        $family = $viewer->hasAnyRole(['student', 'parent']);
        $byStudent = ! $family && $note->student->guardians->isEmpty();

        $reads = $note->reads->filter(fn ($read) => match (true) {
            $family => $read->user_id === $viewer->id,
            $byStudent => $read->user_id === $note->student_id,
            default => $read->user_id !== $note->student_id,
        });

        $who = $family ? '' : ($byStudent ? ' por el estudiante' : ' por el acudiente');

        if ($reads->isEmpty()) {
            return ['label' => 'Sin leer', 'pending' => true];
        }

        if (! $note->isCall()) {
            return ['label' => 'Leída'.$who, 'pending' => false];
        }

        return $reads->contains(fn ($read) => $read->confirmed_at !== null)
            ? ['label' => 'Confirmada'.$who, 'pending' => false]
            : ['label' => 'Leída, sin confirmar', 'pending' => true];
    }

    /** En hora de Colombia: lo guardado está en UTC. */
    public static function date(CarbonInterface $at): string
    {
        return $at->copy()->setTimezone(config('innovartec.timezone'))->locale('es')->translatedFormat('j \d\e F');
    }
}
