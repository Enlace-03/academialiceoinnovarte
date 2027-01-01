<?php

namespace Tests\Feature\Project;

use App\Livewire\Parent\ChildProjects;
use App\Livewire\Shared\Gallery;
use App\Livewire\Student\MyProjects;
use App\Models\User;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Models\GalleryPost;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Actions\ResolveStudentActivitiesAction;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use App\Modules\Tracking\Actions\AggregateThinkingFieldProgressAction;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Un estudiante de otro grado del mismo ciclo no ve el proyecto de un grado. */
class GradeVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private Cycle $cycle;

    private SchoolGrade $grade;

    private SchoolGrade $sibling;

    private Project $wholeCycle;

    private Project $oneGrade;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->cycle = Cycle::factory()->create();
        $this->grade = SchoolGrade::factory()->create(['cycle_id' => $this->cycle->id]);
        $this->sibling = SchoolGrade::factory()->create(['cycle_id' => $this->cycle->id]);
        $this->wholeCycle = Project::factory()->create(['cycle_id' => $this->cycle->id, 'title' => 'Para todo el ciclo']);
        $this->oneGrade = Project::factory()->create(['cycle_id' => $this->cycle->id, 'title' => 'Solo de un grado', 'school_grade_id' => $this->grade->id]);
    }

    private function student(SchoolGrade $grade): User
    {
        return User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
    }

    public function test_scope_and_can_access_project_agree(): void
    {
        $other = Project::factory()->create();

        foreach ([$this->student($this->grade), $this->student($this->sibling), User::factory()->create()->assignRole('student')] as $user) {
            $visible = Project::query()->forGrade($user->schoolGrade)->pluck('id')->sort()->values()->all();
            $allowed = Project::query()->get()->filter(fn (Project $p) => $user->canAccessProject($p))->pluck('id')->sort()->values()->all();

            $this->assertSame($allowed, $visible);
            $this->assertNotContains($other->id, $visible);
        }

        $this->assertTrue($this->student($this->grade)->canAccessProject($this->oneGrade));
        $this->assertFalse($this->student($this->sibling)->canAccessProject($this->oneGrade));
        $this->assertTrue($this->student($this->sibling)->canAccessProject($this->wholeCycle));
    }

    public function test_the_other_grade_never_finds_the_project(): void
    {
        $outsider = $this->student($this->sibling);
        $evidence = ExpectedEvidence::factory()->create(['phase_id' => $this->oneGrade->phases()->first()->id]);
        $thread = ForumThread::factory()->create(['project_id' => $this->oneGrade->id]);
        GalleryPost::factory()->create(['project_id' => $this->oneGrade->id, 'published_at' => now(), 'title' => 'Foto del grado']);

        $this->actingAs($outsider);
        Livewire::test(MyProjects::class)->assertSee('Para todo el ciclo')->assertDontSee('Solo de un grado');
        $this->assertCount(0, app(ResolveStudentActivitiesAction::class)->execute($outsider)->where('project.id', $this->oneGrade->id));
        $this->assertFalse($outsider->can('view', $this->oneGrade));
        $this->assertFalse($outsider->can('view', $thread));
        $this->assertFalse($outsider->can('create', [\App\Modules\Assessment\Models\Submission::class, $evidence]));
        $this->assertCount(0, Livewire::test(Gallery::class)->instance()->posts());
        app(AggregateThinkingFieldProgressAction::class)->execute($outsider);

        $parent = User::factory()->create()->assignRole('parent');
        $parent->children()->attach($outsider->id, ['relationship' => 'madre']);
        $this->actingAs($parent);
        Livewire::test(ChildProjects::class)->assertSee('Para todo el ciclo')->assertDontSee('Solo de un grado');

        $this->actingAs($this->student($this->grade));
        Livewire::test(MyProjects::class)->assertSee('Solo de un grado');
        $this->assertCount(1, Livewire::test(Gallery::class)->instance()->posts());
    }
}
