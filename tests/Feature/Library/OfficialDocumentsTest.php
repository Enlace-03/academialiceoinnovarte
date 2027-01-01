<?php

namespace Tests\Feature\Library;

use App\Livewire\Library\CycleResources;
use App\Livewire\Library\GoalUploadForm;
use App\Livewire\Library\LearningGoals;
use App\Livewire\Library\OfficialDocumentForm;
use App\Livewire\Library\OfficialDocuments;
use App\Modules\Library\Models\LibraryItem;
use Database\Seeders\InstitutionSeeder;
use Livewire\Livewire;

class OfficialDocumentsTest extends LibraryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(InstitutionSeeder::class);
    }

    private function pages(): array
    {
        return [
            route('portal.documents', 'institucionales'), route('portal.documents', 'pedagogicos'),
            route('portal.resources', 'abp'), route('portal.resources', 'talleres'), route('portal.resources', 'catedra'),
        ];
    }

    public function test_pages_render_empty_and_with_documents(): void
    {
        $rector = $this->user('rector');
        $this->actingAs($rector);

        foreach ([...$this->pages(), route('portal.goals'), route('portal.evaluation'), route('portal.library'), route('portal.home')] as $url) {
            $this->get($url)->assertOk();
        }

        Livewire::test(OfficialDocumentForm::class, ['slotKey' => 'pei', 'section' => 'institucional'])
            ->assertSet('title', 'PEI')->assertSet('forFamilies', true)->set('upload', $this->pdf())->call('save')->assertHasNoErrors();
        Livewire::test(OfficialDocumentForm::class, ['slotKey' => 'abp:1:1', 'section' => 'abp'])
            ->set('title', 'ABP 1')->set('upload', $this->pdf())->call('save')->assertHasNoErrors();
        Livewire::test(OfficialDocumentForm::class, ['slotKey' => 'sie', 'section' => 'institucional'])->set('upload', $this->pdf())->call('save');
        Livewire::test(GoalUploadForm::class)->set('topic', 'ambiente')->set('upload', $this->pdf())->call('save')->assertHasNoErrors()->assertDispatched('goal-saved');

        foreach ([...$this->pages(), route('portal.goals'), route('portal.evaluation'), route('portal.library'), route('portal.home')] as $url) {
            $this->get($url)->assertOk();
        }

        $goal = LibraryItem::where('section', 'meta')->sole();
        $this->get(route('portal.goals.show', $goal->uuid))->assertOk();

        $this->actingAs($this->user('teacher'));
        $this->get(route('portal.resources', 'abp'))->assertOk()->assertSee('Ver ABP 1')->assertDontSee('Subir ABP 2');
        $this->get(route('portal.goals'))->assertOk()->assertSee('Relación con el ambiente');
        $this->get(route('portal.evaluation'))->assertForbidden();

        foreach (['student', 'parent'] as $role) {
            $this->actingAs($this->user($role));
            $this->get(route('portal.goals'))->assertForbidden();
            $this->get(route('portal.goals.show', $goal->uuid))->assertForbidden();
            $this->get(route('portal.documents', 'institucionales'))->assertOk()->assertSee('PEI')->assertDontSee('Subir PDF');
            $this->get(route('portal.resources', 'abp'))->assertOk()->assertDontSee('Ver ABP 1');
            $this->get(route('portal.library'))->assertOk()->assertDontSee('Recursos pedagógicos');
            $this->get(route('portal.home'))->assertOk();
        }
    }

    public function test_only_directors_upload_or_replace(): void
    {
        $item = LibraryItem::factory()->official('pei')->create();
        $this->actingAs($this->user('teacher'));

        Livewire::test(OfficialDocuments::class, ['seccion' => 'institucionales'])->call('uploadOfficial', 'manual')->assertForbidden();
        Livewire::test(OfficialDocuments::class, ['seccion' => 'institucionales'])->call('replace', $item->uuid)->assertForbidden();
        Livewire::test(CycleResources::class, ['seccion' => 'abp'])->call('uploadOfficial', 'abp:1:1')->assertForbidden();
        Livewire::test(LearningGoals::class)->call('openGoal')->assertForbidden();
        Livewire::test(OfficialDocumentForm::class)->assertForbidden();
        Livewire::test(GoalUploadForm::class)->assertForbidden();
    }

    public function test_a_title_that_matches_an_empty_slot_takes_it(): void
    {
        $this->actingAs($this->user('rector'));

        Livewire::test(OfficialDocumentForm::class, ['section' => 'institucional'])
            ->set('title', 'manual de convivencia')->set('upload', $this->pdf())->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('library_items', ['slot' => 'manual']);
    }
}
