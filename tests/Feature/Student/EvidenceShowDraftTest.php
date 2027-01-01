<?php

namespace Tests\Feature\Student;

use App\Livewire\Student\EvidenceShow;
use App\Models\User;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Project\Models\ExpectedEvidence;
use App\Modules\Project\Models\Project;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/** "Tu entrega": borrador, confirmación, ventana de entregada y anular. */
class EvidenceShowDraftTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Project $project;

    private ExpectedEvidence $evidence;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
        Storage::fake('local');

        $cycle = Cycle::factory()->create(['order' => 3]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);
        $this->student = User::factory()->create(['school_grade_id' => $grade->id])->assignRole('student');
        $this->project = Project::factory()->create(['cycle_id' => $cycle->id]);
        $this->evidence = ExpectedEvidence::factory()->create(['phase_id' => $this->project->phases()->first()->id]);
    }

    private function panel()
    {
        return Livewire::actingAs($this->student)
            ->test(EvidenceShow::class, ['project' => $this->project, 'evidence' => $this->evidence]);
    }

    public function test_saving_twice_does_not_duplicate_the_attachments_and_the_draft_comes_back(): void
    {
        $this->panel()
            ->set('textContent', 'Voy en la mitad.')
            ->set('newDocuments', [UploadedFile::fake()->createWithContent('plan.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF")])
            ->set('linkInput', 'https://example.com/a')
            ->call('addLink')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertSee('Borrador guardado')
            ->call('saveDraft');

        $submission = Submission::query()->sole();
        $this->assertSame('draft', $submission->status);
        $this->assertSame(2, $submission->attachments()->count());

        $this->panel()->assertSet('textContent', 'Voy en la mitad.')->assertSee('plan.pdf')->assertSee('Borrador');
    }

    public function test_the_confirmation_only_opens_for_a_valid_form(): void
    {
        $this->panel()->call('askToSubmit')->assertHasErrors(['attachments'])->assertSet('confirming', false);

        $this->panel()
            ->set('textContent', 'Lista.')
            ->set('linkInput', 'https://example.com/a')
            ->call('addLink')
            ->call('askToSubmit')
            ->assertSet('confirming', true)
            ->assertSee('1 texto y 1 link')
            ->call('submit')
            ->assertSee('Actividad entregada');
    }

    public function test_a_video_must_be_a_youtube_link(): void
    {
        $this->panel()
            ->call('openLinkField', 'video')
            ->set('linkInput', 'https://example.com/video.mp4')
            ->call('addLink')
            ->assertHasErrors(['linkInput'])
            ->assertSee('Por ahora los videos se entregan con un enlace de YouTube.')
            ->set('linkInput', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
            ->call('addLink')
            ->assertHasNoErrors();
    }

    public function test_withdrawing_returns_to_the_form_with_everything(): void
    {
        $this->panel()
            ->set('textContent', 'Mi respuesta.')
            ->call('submit')
            ->call('withdraw')
            ->assertSet('editing', true)
            ->assertSet('textContent', 'Mi respuesta.');

        $this->assertSame('draft', Submission::query()->sole()->status);
    }

    public function test_the_delivered_flag_cannot_be_set_from_the_browser(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        $this->panel()->set('justDelivered', true);
    }
}
