<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Support\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TeacherGradeAssignment> */
class TeacherGradeAssignmentFactory extends Factory
{
    protected $model = TeacherGradeAssignment::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'school_grade_id' => SchoolGrade::factory(),
            'year' => AcademicYear::current(),
            'is_director' => false,
        ];
    }
}
