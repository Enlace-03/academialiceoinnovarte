<?php

declare(strict_types=1);

namespace App\Livewire\Staff;

/** Escritorio de rectoría y coordinación: mismo origen de datos, alcance institucional. */
class DirectorDashboard extends TeacherDashboard
{
    protected string $role = 'director';
}
