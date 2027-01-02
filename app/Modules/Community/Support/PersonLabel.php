<?php

declare(strict_types=1);

namespace App\Modules\Community\Support;

use App\Models\User;

/** La línea que acompaña a un nombre en el chat. Nunca muestra el correo. */
final class PersonLabel
{
    /** @param  array<int, int>  $directorIds  Directores del grupo de quien mira. */
    public static function for(User $person, array $directorIds = []): string
    {
        if ($person->hasRole('teacher')) {
            $field = in_array($person->id, $directorIds, true) ? 'Director de grupo' : $person->teacherProfile?->thinkingField?->name;

            return $field === null ? 'Docente' : "Docente · {$field}";
        }

        if ($person->hasRole('rector')) {
            return 'Rectoría';
        }

        if ($person->hasRole('coordinator')) {
            return 'Coordinación';
        }

        if ($person->hasRole('parent')) {
            $names = $person->children->pluck('name')->join(', ', ' y ');

            return $names === '' ? 'Acudiente' : "Acudiente de: {$names}";
        }

        return $person->schoolGrade === null ? 'Estudiante' : "Estudiante · {$person->schoolGrade->name}";
    }
}
