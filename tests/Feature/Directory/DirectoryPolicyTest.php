<?php

namespace Tests\Feature\Directory;

use App\Models\User;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class DirectoryPolicyTest extends TestCase
{
    use RefreshDatabase;

    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
    }

    private function user(string $role): User
    {
        return $this->users[$role] ??= User::factory()->create()->assignRole($role);
    }

    private function fresh(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    public function test_who_can_do_what(): void
    {
        $teacher = $this->fresh('teacher');
        $student = $this->fresh('student');
        $roles = ['super_admin', 'rector', 'coordinator', 'secretary', 'teacher', 'student', 'parent'];

        $expected = [
            'viewDirectory' => [['super_admin', 'rector', 'coordinator', 'teacher'], User::class],
            'createTeacher' => [['super_admin', 'rector'], User::class],
            'updateTeacher' => [['super_admin', 'rector'], $teacher],
            'deactivateTeacher' => [['super_admin', 'rector'], $teacher],
            'viewStudentProfile' => [['super_admin', 'rector', 'coordinator', 'teacher'], $student],
            'createStudent' => [['super_admin', 'rector', 'secretary'], User::class],
            'updateStudent' => [['super_admin', 'rector', 'secretary'], $student],
            'deactivateStudent' => [['super_admin', 'rector', 'secretary'], $student],
            'resetPassword' => [['super_admin', 'rector', 'secretary'], $student],
        ];

        foreach ($expected as $ability => [$allowed, $argument]) {
            foreach ($roles as $role) {
                $this->assertSame(
                    in_array($role, $allowed, true),
                    Gate::forUser($this->user($role))->allows($ability, $argument),
                    "{$role} / {$ability}",
                );
            }
        }
    }

    public function test_nobody_deactivates_or_resets_themself_and_teacher_abilities_need_a_teacher(): void
    {
        $rector = $this->user('rector');

        $this->assertFalse($rector->can('resetPassword', $rector));
        $this->assertFalse($rector->can('updateTeacher', $this->fresh('coordinator')));
        $this->assertFalse($rector->can('updateStudent', $this->fresh('parent')));

        $inactive = $this->fresh('teacher');
        $inactive->update(['is_active' => false]);
        $this->assertFalse($rector->can('resetPassword', $inactive));
        $this->assertTrue($rector->can('resetPassword', $this->fresh('teacher')));
    }
}
