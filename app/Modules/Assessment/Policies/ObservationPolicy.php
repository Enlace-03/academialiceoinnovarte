<?php

declare(strict_types=1);

namespace App\Modules\Assessment\Policies;

use App\Models\User;
use App\Modules\Assessment\Models\Observation;
use App\Modules\Community\Support\ContactDirectory;

/**
 * "own" se define por Observation::teacher_id — mismo patrón own/all que
 * ProjectPolicy. observations.view.all es de solo lectura (coordinator hoy
 * solo ve, no escribe observaciones de otros).
 */
class ObservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('observations.view.all')
            || $user->hasPermissionTo('observations.write.own')
            || $user->hasPermissionTo('observations.write.all');
    }

    /**
     * Personal: las suyas, o todas con permiso de ver. Estudiante y acudiente:
     * solo las enviadas sobre sí mismo o sus hijos.
     */
    public function view(User $user, Observation $observation): bool
    {
        if ($user->hasPermissionTo('observations.view.all')
            || $user->hasPermissionTo('observations.write.all')
            || ($user->hasPermissionTo('observations.write.own') && $observation->teacher_id === $user->id)) {
            return true;
        }

        if (! $observation->isShared() || ! $user->is_active) {
            return false;
        }

        return ($user->hasRole('student') && $observation->student_id === $user->id)
            || ($user->hasRole('parent') && $user->children()->active()->whereKey($observation->student_id)->exists());
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('observations.write.own')
            || $user->hasPermissionTo('observations.write.all');
    }

    /** Una nota enviada no se edita ni se borra desde ningún lado: la familia pudo leerla. */
    public function update(User $user, Observation $observation): bool
    {
        return ! $observation->isShared() && $this->writes($user, $observation);
    }

    public function delete(User $user, Observation $observation): bool
    {
        return $this->update($user, $observation);
    }

    /** Enviar a un estudiante. "Sus estudiantes" es la misma regla del chat. */
    public function send(User $user, User $student): bool
    {
        if (! $user->is_active || ! $student->is_active || ! $student->hasRole('student')) {
            return false;
        }

        if ($user->hasPermissionTo('observations.write.all')) {
            return true;
        }

        return $user->hasPermissionTo('observations.write.own')
            && app(ContactDirectory::class)->contacts($user, 'students')->whereKey($student->id)->exists();
    }

    /** Rectoría siempre; quien la escribió, mientras nadie la haya leído. */
    public function withdraw(User $user, Observation $observation): bool
    {
        if (! $observation->isShared()) {
            return false;
        }

        if ($user->hasPermissionTo('observations.write.all')) {
            return true;
        }

        return $this->writes($user, $observation) && ! $observation->reads()->exists();
    }

    /** Confirmar es de un llamado de atención, y solo de quien lo recibió. */
    public function confirm(User $user, Observation $observation): bool
    {
        return $observation->isShared() && $observation->isCall()
            && $user->hasAnyRole(['student', 'parent'])
            && $this->view($user, $observation);
    }

    private function writes(User $user, Observation $observation): bool
    {
        return $user->hasPermissionTo('observations.write.all')
            || ($user->hasPermissionTo('observations.write.own') && $observation->teacher_id === $user->id);
    }
}
