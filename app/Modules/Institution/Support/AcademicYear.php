<?php

declare(strict_types=1);

namespace App\Modules\Institution\Support;

use App\Modules\Institution\Models\InstitutionSetting;

final class AcademicYear
{
    public static function current(): int
    {
        return (int) InstitutionSetting::get('current_academic_year', config('school.current_academic_year'));
    }
}
