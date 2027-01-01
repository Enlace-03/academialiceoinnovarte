<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DelegationCeilingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
    }

    private function user(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    public function test_rector_can_assign_and_manage_teachers(): void
    {
        $rector = $this->user('rector');

        $this->assertContains('teacher', $rector->assignableRoles()->pluck('name')->all());
        $this->assertTrue($rector->canManageUser($this->user('teacher')));
        $this->assertTrue($rector->can('update', $this->user('teacher')));
    }

    public function test_coordinator_and_secretary_still_cannot_manage_teachers(): void
    {
        foreach (['coordinator', 'secretary'] as $role) {
            $actor = $this->user($role);

            $this->assertNotContains('teacher', $actor->assignableRoles()->pluck('name')->all(), $role);
            $this->assertFalse($actor->canManageUser($this->user('teacher')), $role);
        }
    }

    public function test_own_never_covers_all(): void
    {
        $actor = User::factory()->create();
        $actor->givePermissionTo('projects.view.own');
        $target = User::factory()->create();
        $target->givePermissionTo('projects.view.all');

        $this->assertFalse($actor->canManageUser($target));
    }

    public function test_nobody_but_a_super_admin_manages_a_super_admin(): void
    {
        $admin = $this->user('super_admin');

        $this->assertFalse($this->user('rector')->canManageUser($admin));
        $this->assertNotContains('super_admin', $this->user('rector')->assignableRoles()->pluck('name')->all());
        $this->assertTrue($this->user('super_admin')->canManageUser($admin));
    }
}
