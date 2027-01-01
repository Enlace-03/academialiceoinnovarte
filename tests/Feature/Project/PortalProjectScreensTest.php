<?php

namespace Tests\Feature\Project;

use App\Livewire\Assessment\AssessmentHome;
use App\Livewire\Assessment\EvaluateIndex;
use App\Livewire\Assessment\EvaluateSubmission;
use App\Livewire\Assessment\RubricForm;
use App\Livewire\Assessment\RubricIndex;
use App\Livewire\Assessment\RubricShow;
use App\Livewire\Project\ProjectForm;
use App\Livewire\Project\ProjectIndex;
use App\Livewire\Project\ProjectSubmissions;
use App\Models\User;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Assessment\Models\RubricCriterion;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Communication\Notifications\NewProjectPublished;
use App\Modules\Project\Actions\CreateProjectWithActivitiesAction;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RubricLevelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PortalProjectScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Cycle $cycle;

    private SchoolGrade $grade;

    private ThinkingField $field;

    private Rubric $rubric;

    private RubricCriterion $criterion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RubricLevelSeeder::class);
        Institution::factory()->create();
        Storage::fake('local');
        $this->travelTo('2027-03-01 15:00:00');

        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->cycle = Cycle::factory()->create(['order' => 3]);
        $this->grade = SchoolGrade::factory()->create(['cycle_id' => $this->cycle->id]);
        $this->student = User::factory()->create(['name' => 'Ana Prueba', 'school_grade_id' => $this->grade->id])->assignRole('student');
        $this->field = ThinkingField::factory()->create();
        $this->rubric = Rubric::factory()->create(['created_by_user_id' => $this->teacher->id, 'name' => 'Rúbrica del agua']);
        $this->criterion = RubricCriterion::factory()->create(['rubric_id' => $this->rubric->id, 'name' => 'Claridad']);
    }

    private function form(array $overrides = [])
    {
        $data = [
            'title' => 'El agua que compartimos',
            'fieldId' => (string) $this->field->id,
            'question' => '¿De dónde viene el agua?',
            'cycleId' => (string) $this->cycle->id,
            'gradeId' => (string) $this->grade->id,
            'startsOn' => '2027-03-01',
            'closesOn' => '2027-03-30',
            'rubricId' => (string) $this->rubric->id,
            'activities' => [
                ['id' => null, 'key' => 'a', 'text' => 'Investigar', 'due_date' => '2027-03-10', 'formats' => ['texto'], 'phase' => ''],
                ['id' => null, 'key' => 'b', 'text' => 'Exponer', 'due_date' => '2027-03-20', 'formats' => ['foto', 'link'], 'phase' => ''],
            ],
            ...$overrides,
        ];

        $this->actingAs($this->teacher);
        $component = Livewire::test(ProjectForm::class);
        $component->set('cycleId', $data['cycleId']);

        foreach ($data as $key => $value) {
            $component->set($key, $value);
        }

        return $component;
    }

    private function created(): Project
    {
        $this->form()->call('save')->assertHasNoErrors();

        return Project::query()->where('title', 'El agua que compartimos')->firstOrFail();
    }

    public function test_a_free_project_gets_one_phase_per_activity_and_is_published(): void
    {
        Notification::fake();
        $project = $this->created();

        $this->assertSame('published', $project->status);
        $this->assertSame('libre', $project->structure);
        $this->assertSame(2, $project->phases()->count());
        $this->assertTrue($project->fitsSimpleForm());
        $this->assertSame(['foto', 'link'], ExpectedEvidence::query()->where('description', 'Exponer')->first()->accepted_formats);
        Notification::assertSentTo($this->student, NewProjectPublished::class);
    }

    public function test_the_four_phases_keep_the_institutional_ones(): void
    {
        $activity = ['id' => null, 'key' => 'a', 'text' => 'Investigar', 'due_date' => '2027-03-10', 'formats' => ['texto'], 'phase' => '2'];
        $this->form(['structure' => 'fases', 'activities' => [$activity]])->call('save')->assertHasNoErrors();
        $project = Project::query()->latest('id')->first();

        $this->assertSame(4, $project->phases()->count());
        $this->assertTrue($project->fitsSimpleForm());
    }

    public function test_the_form_reports_errors_next_to_each_activity(): void
    {
        $this->form(['activities' => [['id' => null, 'key' => 'a', 'text' => '', 'due_date' => '2027-04-15', 'formats' => [], 'phase' => '']]])
            ->call('save')
            ->assertHasErrors(['activities.0.text', 'activities.0.due_date', 'activities.0.formats']);

        $this->assertSame(0, Project::count());
    }

    public function test_materials_are_private_to_those_who_see_the_project(): void
    {
        // Las subidas simuladas de Livewire llegan vacías: aquí se llama la Action.
        $project = app(CreateProjectWithActivitiesAction::class)->execute($this->teacher, [
            'type' => 'abp', 'structure' => 'libre', 'title' => 'Con material', 'fieldId' => $this->field->id, 'question' => 'x',
            'cycleId' => $this->cycle->id, 'gradeId' => $this->grade->id, 'startsOn' => '2027-03-01', 'closesOn' => '2027-03-30',
            'rubricId' => $this->rubric->id, 'activities' => [['text' => 'Uno', 'due_date' => '2027-03-10', 'formats' => ['texto']]],
            'cover' => UploadedFile::fake()->image('portada.png'), 'newFiles' => [UploadedFile::fake()->image('foto.jpg')],
            'links' => ['https://example.com'],
        ]);
        $material = $project->materials()->whereNotNull('file_path')->first();

        $this->assertSame(2, $project->materials()->count());
        $this->assertNotNull($project->cover_path);

        $this->actingAs($this->student)->get(route('projects.cover', $project))->assertOk();
        $this->actingAs($this->student)->get(route('projects.material', $material))->assertOk();
        $outsider = User::factory()->create()->assignRole('student');
        $this->actingAs($outsider)->get(route('projects.material', $material))->assertForbidden();
    }

    public function test_editing_keeps_started_activities_and_the_grade(): void
    {
        $project = $this->created();
        $evidence = ExpectedEvidence::query()->where('description', 'Investigar')->first();
        Submission::factory()->draft()->create(['expected_evidence_id' => $evidence->id, 'student_id' => $this->student->id]);
        $sibling = SchoolGrade::factory()->create(['cycle_id' => $this->cycle->id]);

        Livewire::test(ProjectForm::class, ['project' => $project])->set('gradeId', (string) $sibling->id)->call('save')->assertHasErrors('gradeId');

        $edit = Livewire::test(ProjectForm::class, ['project' => $project]);
        $edit->set('activities', [$edit->get('activities')[1]])->call('save')->assertHasErrors('activities');

        $edit = Livewire::test(ProjectForm::class, ['project' => $project]);
        $edit->set('activities', [$edit->get('activities')[0]])->call('save')->assertHasNoErrors();
        $this->assertSame(1, $project->phases()->count());
    }

    public function test_register_in_class_then_evaluate(): void
    {
        $project = $this->created();
        $evidence = ExpectedEvidence::query()->where('description', 'Investigar')->first();

        Livewire::test(ProjectSubmissions::class, ['project' => $project])
            ->assertSee('Ana Prueba')
            ->call('askRegister', $this->student->uuid)
            ->set('note', 'Expuso en clase')
            ->call('register');

        $submission = Submission::query()->where('expected_evidence_id', $evidence->id)->firstOrFail();
        $this->assertSame('submitted', $submission->status);

        Livewire::test(EvaluateSubmission::class, ['submission' => $submission])
            ->assertSee('Expuso en clase')
            ->call('save')->assertHasErrors('overall')
            ->set("levels.{$this->criterion->id}", 'logro_esperado')
            ->assertSet('overall', 'logro_esperado')
            ->set('observation', 'Solo para el equipo')
            ->call('save')->assertHasNoErrors()
            ->assertSee('Evaluación guardada.')
            ->assertSee('Ya calificaste todas las entregas.');

        $this->assertSame('evaluated', $submission->fresh()->status);
        $this->actingAs($this->student)->get(route('student.evidence.show', [$project, $evidence]))
            ->assertOk()->assertDontSee('Solo para el equipo');
    }

    public function test_registering_over_a_draft_asks_first(): void
    {
        $project = $this->created();
        $evidence = ExpectedEvidence::query()->where('description', 'Investigar')->first();
        Submission::factory()->draft()->create(['expected_evidence_id' => $evidence->id, 'student_id' => $this->student->id, 'text_content' => 'Secreto del borrador']);

        Livewire::test(ProjectSubmissions::class, ['project' => $project])
            ->assertDontSee('Secreto del borrador')
            ->call('askRegister', $this->student->uuid)
            ->assertSee('Reemplazar el borrador')
            ->assertDontSee('Secreto del borrador')
            ->call('register')->assertHasErrors('replaceDraft')
            ->set('replaceDraft', true)
            ->call('register')->assertHasNoErrors();
    }

    public function test_every_staff_screen_opens(): void
    {
        $project = $this->created();

        foreach ([
            route('portal.assessment'), route('portal.rubrics'), route('portal.rubrics.create'), route('portal.rubrics.show', $this->rubric),
            route('portal.rubrics.edit', $this->rubric), route('portal.evaluate'), route('portal.projects'), route('portal.projects.create'),
            route('portal.projects.edit', $project), route('portal.projects.submissions', $project),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        foreach ([AssessmentHome::class, RubricIndex::class, EvaluateIndex::class, ProjectIndex::class] as $component) {
            Livewire::test($component)->assertOk();
        }

        $this->assertStringNotContainsString('%', strip_tags(Livewire::test(RubricShow::class, ['rubric' => $this->rubric])->html()));
    }

    public function test_students_and_families_cannot_open_staff_screens(): void
    {
        $project = $this->created();

        foreach ([$this->student, User::factory()->create()->assignRole('parent')] as $user) {
            foreach ([route('portal.assessment'), route('portal.rubrics'), route('portal.evaluate'), route('portal.projects'), route('portal.projects.create'), route('portal.projects.submissions', $project)] as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }

    public function test_the_rubric_form_creates_and_deleting_keeps_it_usable(): void
    {
        $this->actingAs($this->teacher);

        $component = Livewire::test(RubricForm::class)
            ->set('name', 'Nueva')->set('fieldId', (string) $this->field->id)
            ->set('cycleId', (string) $this->cycle->id)->set('gradeId', (string) $this->grade->id)->set('period', '1')
            ->call('save')->assertHasErrors('criteria.0.name');

        $criteria = $component->get('criteria');
        $criteria = [array_merge($criteria[0], ['name' => 'Uno', 'levels' => array_fill_keys(array_keys($criteria[0]['levels']), 'x')])];
        $component->set('criteria', $criteria)->call('save')->assertHasNoErrors();

        $rubric = Rubric::query()->where('name', 'Nueva')->firstOrFail();
        Livewire::test(RubricIndex::class)->call('askDelete', $rubric->uuid)->call('delete');
        $this->assertTrue($rubric->fresh()->trashed());
    }

    public function test_the_student_sees_cover_materials_and_only_accepted_formats(): void
    {
        $guide = LibraryItem::factory()->create([
            'slot' => 'abp:3:1', 'status' => LibraryItem::PUBLISHED, 'mime_type' => 'application/pdf',
            'file_path' => 'library/guia.pdf', 'for_students' => false, 'for_families' => false,
        ]);
        $project = $this->created();
        $project->update(['guide_item_id' => $guide->id]);
        $evidence = ExpectedEvidence::query()->where('description', 'Exponer')->first();

        $this->assertTrue($this->student->can('view', $guide));
        $this->assertFalse(User::factory()->create()->assignRole('student')->can('view', $guide));

        $this->actingAs($this->student);
        $this->get(route('student.projects.show', $project->uuid))->assertOk()->assertSee('Guía de la institución');
        $this->get(route('student.evidence.show', [$project, $evidence]))
            ->assertOk()->assertSee('Puedes entregar: foto o link.')->assertDontSee('Escribe aquí tu respuesta');
        $this->get(route('student.projects.index'))->assertOk()->assertSee('ABP');

        $this->travelTo('2027-04-02 15:00:00');
        $this->get(route('student.evidence.show', [$project, $evidence]))
            ->assertOk()->assertSee('Este proyecto cerró el 30 de marzo.')->assertDontSee('Lo que vas a entregar');
    }
}
