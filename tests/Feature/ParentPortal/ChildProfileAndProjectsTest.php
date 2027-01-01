<?php

namespace Tests\Feature\ParentPortal;

use App\Livewire\Parent\ChildProfile;
use App\Livewire\Parent\ChildProjects;
use App\Models\User;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\Project;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Proyectos y perfil del hijo, y qué hijo se está viendo. */
class ChildProfileAndProjectsTest extends TestCase
{
    use RefreshDatabase;

    private User $guardian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);

        $this->guardian = User::factory()->create(['name' => 'Acudiente Uno', 'email' => 'acudiente.uno@example.test'])->assignRole('parent');
    }

    private function child(string $name, int $cycleOrder, array $attributes = []): User
    {
        $cycle = Cycle::factory()->create(['order' => $cycleOrder]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $child = User::factory()->create($attributes + ['name' => $name, 'school_grade_id' => $grade->id])->assignRole('student');
        $this->guardian->children()->attach($child->id, ['relationship' => 'madre']);

        return $child;
    }

    public function test_the_chosen_child_is_kept_between_screens(): void
    {
        $ana = $this->child('Ana', 3);
        $beto = $this->child('Beto', 3);
        Project::factory()->create(['cycle_id' => $beto->schoolGrade->cycle_id, 'title' => 'Proyecto de Beto']);

        $this->actingAs($this->guardian)->get(route('parent.profile'))->assertOk()->assertSee($ana->name);
        $this->actingAs($this->guardian)->get(route('parent.profile', ['hijo' => $beto->uuid]))->assertOk();

        $this->actingAs($this->guardian)->get(route('parent.projects.index'))
            ->assertOk()
            ->assertSee('Proyecto de Beto');
    }

    public function test_a_child_of_another_family_is_not_found_and_a_stale_session_is_ignored(): void
    {
        $this->child('Ana', 3);
        $other = User::factory()->create()->assignRole('student');

        foreach (['parent.profile', 'parent.projects.index'] as $route) {
            $this->actingAs($this->guardian)->get(route($route, ['hijo' => $other->uuid]))->assertNotFound();
            $this->actingAs($this->guardian)->withSession(['portal_child' => $other->uuid])->get(route($route))->assertOk();
        }

        $this->actingAs($this->guardian);
        Livewire::test(ChildProjects::class)->set('childUuid', $other->uuid)->assertNotFound();
    }

    public function test_only_guardians_reach_these_screens(): void
    {
        $student = $this->child('Ana', 3);

        $this->actingAs($student)->get(route('parent.profile'))->assertForbidden();
        $this->actingAs($student)->get(route('parent.projects.index'))->assertForbidden();
    }

    public function test_a_guardian_without_children_is_told_so(): void
    {
        $this->actingAs($this->guardian)->get(route('parent.profile'))->assertOk()->assertSee('No tienes estudiantes vinculados todavía.');
        $this->actingAs($this->guardian)->get(route('parent.projects.index'))->assertOk()->assertSee('No tienes estudiantes vinculados todavía.');
    }

    public function test_the_photo_button_depends_on_the_cycle_and_the_block(): void
    {
        $small = $this->child('Ana', 1);
        $this->actingAs($this->guardian);

        Livewire::test(ChildProfile::class)->assertSee('Cambiar foto')->call('open')->assertSee('Cambiar foto del estudiante');

        $small->forceFill(['photo_upload_blocked' => true])->save();
        Livewire::test(ChildProfile::class)->assertSee('La subida de fotos está deshabilitada para este estudiante.');

        $older = $this->child('Beto', 4);
        Livewire::withQueryParams(['hijo' => $older->uuid])->test(ChildProfile::class)
            ->assertSee('Cada estudiante cambia su foto desde su perfil.')
            ->call('open')
            ->assertForbidden();
    }

    public function test_the_primary_contact_shows_name_and_relationship_only(): void
    {
        $child = $this->child('Ana', 3);
        $primary = User::factory()->create(['name' => 'Contacto Principal', 'email' => 'contacto.principal@example.test'])->assignRole('parent');
        $primary->children()->attach($child->id, ['relationship' => 'padre', 'is_primary_contact' => true]);

        $this->actingAs($this->guardian)->get(route('parent.profile'))
            ->assertSee(['Contacto Principal', 'Padre'])
            ->assertDontSee('contacto.principal@example.test');
    }
}
