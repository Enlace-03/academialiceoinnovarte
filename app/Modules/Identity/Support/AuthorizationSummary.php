<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Models\User;
use App\Modules\Identity\Models\DataAuthorization;
use App\Modules\Identity\Models\DataTreatmentConsent;

/** Estado de las cuatro autorizaciones: true autorizado, false no autorizado, null pendiente. */
final class AuthorizationSummary
{
    public const LABELS = [
        'imagen' => 'Uso de imagen',
        'informacion' => 'Uso de información',
        'datos' => 'Tratamiento de datos',
        'publicacion' => 'Publicación',
    ];

    /** @return array<string, ?bool> */
    public static function forStudent(User $student, ?User $guardian): array
    {
        $summary = array_fill_keys(array_keys(self::LABELS), null);

        if ($guardian === null) {
            return $summary;
        }

        foreach (DataAuthorization::current($student, $guardian) as $type => $row) {
            $summary[$type] = $row->granted;
        }

        // Los datos de un estudiante los rige el consentimiento legal, no esta tabla.
        $summary['datos'] = DataTreatmentConsent::where('student_id', $student->id)->where('parent_id', $guardian->id)->exists() ? true : null;

        return $summary;
    }

    /** @return array<string, ?bool> */
    public static function forTeacher(User $teacher): array
    {
        $summary = array_fill_keys(array_keys(self::LABELS), null);

        foreach (DataAuthorization::current($teacher, $teacher) as $type => $row) {
            $summary[$type] = $row->granted;
        }

        return $summary;
    }
}
