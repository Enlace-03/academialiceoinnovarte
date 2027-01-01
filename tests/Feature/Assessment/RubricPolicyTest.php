<?php

namespace Tests\Feature\Assessment;

use App\Models\User;
use App\Modules\Assessment\Models\Rubric;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RubricPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
    }

    public function test_rector_and_coordinator_manage_any_rubric_and_teachers_only_their_own(): void
    {
        $rubric = Rubric::factory()->create();

        foreach (['teacher' => false, 'coordinator' => true, 'rector' => true] as $role => $changesOthers) {
            $user = User::factory()->create()->assignRole($role);

            $this->assertTrue($user->can('create', Rubric::class), "{$role} debería poder crear rúbricas");
            $this->assertTrue($user->can('view', $rubric));
            $this->assertSame($changesOthers, $user->can('update', $rubric), $role);
        }

        $teacher = User::factory()->create()->assignRole('teacher');
        $this->assertTrue($teacher->can('update', Rubric::factory()->create(['created_by_user_id' => $teacher->id])));
    }

    public function test_secretary_cannot_manage_rubrics(): void
    {
        $secretary = User::factory()->create()->assignRole('secretary');
        $rubric = Rubric::factory()->create();

        $this->assertFalse($secretary->can('create', Rubric::class));
        $this->assertFalse($secretary->can('update', $rubric));
    }
}
