<?php

namespace Tests\Feature\Library;

use App\Modules\Library\Actions\CreateLibraryItemAction;
use App\Modules\Library\Actions\DeleteLibraryItemAction;
use App\Modules\Library\Actions\ListLibraryItemsAction;
use App\Modules\Library\Actions\ResolveLibraryNeighborsAction;
use App\Modules\Library\Actions\ReviewLibraryItemAction;
use App\Modules\Library\Actions\SaveOfficialDocumentAction;
use App\Modules\Library\Actions\UpdateLibraryItemAction;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LibraryItemActionsTest extends LibraryTestCase
{
    private function data(array $extra = []): array
    {
        return $extra + ['type' => 'documento', 'title' => 'Guía', 'for_teachers' => true, 'for_students' => true];
    }

    public function test_creates_each_type(): void
    {
        $teacher = $this->user('teacher');
        $create = app(CreateLibraryItemAction::class);

        $doc = $create->execute($teacher, $this->data(), $this->pdf());
        $song = $create->execute($teacher, $this->data(['type' => 'cancion', 'performer' => 'Alguien']), $this->mp3());
        $image = $create->execute($teacher, $this->data(['type' => 'imagen']), UploadedFile::fake()->image('a.png', 40, 30));
        $video = $create->execute($teacher, $this->data(['type' => 'video', 'url' => 'https://youtu.be/dQw4w9WgXcQ']));
        $link = $create->execute($teacher, $this->data(['type' => 'link', 'url' => 'https://www.example.com/x']));

        $this->assertSame('application/pdf', $doc->mime_type);
        $this->assertSame('audio/mpeg', $song->mime_type);
        $this->assertSame('image/jpeg', $image->mime_type);
        $this->assertStringEndsWith('.jpg', $image->file_path);
        $this->assertNull($video->file_path);
        $this->assertSame('example.com', $link->host());
        Storage::disk('local')->assertExists([$doc->file_path, $song->file_path, $image->file_path]);
        $this->assertSame(['docente', 'publicado', 'general'], [$doc->author_kind, $doc->status, $doc->section]);
    }

    public function test_student_upload_waits_for_review_whatever_it_asks(): void
    {
        $item = app(CreateLibraryItemAction::class)->execute(
            $this->user('student'), $this->data(['section' => 'abp', 'status' => 'publicado']), $this->pdf());

        $this->assertSame(['estudiante', 'en_revision', 'general'], [$item->author_kind, $item->status, $item->section]);
    }

    public function test_editing_approved_student_work_sends_it_back_to_review(): void
    {
        [$student, $teacher] = [$this->user('student'), $this->user('teacher')];
        $item = app(CreateLibraryItemAction::class)->execute($student, $this->data(), $this->pdf());
        app(ReviewLibraryItemAction::class)->execute($teacher, $item, true);
        $this->assertSame('publicado', $item->fresh()->status);

        $old = $item->file_path;
        $item = app(UpdateLibraryItemAction::class)->execute($student, $item->fresh(), $this->data(['title' => 'Otra']), $this->pdf('b.pdf', 'nuevo'));

        $this->assertSame('en_revision', $item->status);
        $this->assertNull($item->reviewed_at);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($item->file_path);
    }

    public function test_a_second_review_fails(): void
    {
        $item = LibraryItem::factory()->fromStudent($this->user('student'))->create();
        $review = app(ReviewLibraryItemAction::class);
        $review->execute($this->user('teacher'), $item, false, 'Falta la fuente');
        $this->assertSame(['no_aprobado', 'Falta la fuente'], [$item->status, $item->review_note]);

        $this->expectException(ValidationException::class);
        $review->execute($this->user('teacher'), $item, true);
    }

    public function test_replacing_an_official_pdf_keeps_the_row_and_deleting_frees_the_slot(): void
    {
        $rector = $this->user('rector');
        $save = app(SaveOfficialDocumentAction::class);

        $first = $save->execute($rector, 'pei', [], $this->pdf());
        $this->assertSame(['PEI', 'institucional', true, true], [$first->title, $first->section, $first->for_students, $first->for_families]);

        $second = $save->execute($rector, 'pei', [], $this->pdf('nuevo.pdf', 'v2'));
        $this->assertSame([$first->id, $first->uuid], [$second->id, $second->uuid]);
        Storage::disk('local')->assertMissing($first->file_path);
        Storage::disk('local')->assertExists($second->file_path);

        app(DeleteLibraryItemAction::class)->execute($rector, $second);
        Storage::disk('local')->assertMissing($second->file_path);
        $this->assertSoftDeleted($second);
        $this->assertNull($second->fresh()->slot);

        $this->assertNotSame($first->id, $save->execute($rector, 'pei', [], $this->pdf())->id);
    }

    public function test_goals_and_module_slots(): void
    {
        $rector = $this->user('rector');
        $goal = app(SaveOfficialDocumentAction::class)->execute(
            $rector, 'meta:ambiente:todos:2027', ['topic' => 'ambiente', 'school_year' => 2027], $this->pdf());

        $this->assertSame('Relación con el ambiente · Todos los ciclos · 2027', $goal->title);
        $this->assertSame([true, false, false], [$goal->for_teachers, $goal->for_students, $goal->for_families]);

        $abp = app(SaveOfficialDocumentAction::class)->execute($rector, 'abp:2:3', ['cycle_id' => null], $this->pdf());
        $this->assertSame(['ABP 3', false], [$abp->title, $abp->for_students]);
    }

    public function test_a_full_library_saves_nothing(): void
    {
        config(['library.limits.total_mb' => 0]);

        try {
            app(CreateLibraryItemAction::class)->execute($this->user('teacher'), $this->data(), $this->pdf());
            $this->fail('Debió fallar.');
        } catch (ValidationException) {
        }

        $this->assertSame(0, LibraryItem::count());
        $this->assertSame([], Storage::disk('local')->allFiles('library'));
    }

    public function test_list_hides_pending_work_of_others_and_neighbors_follow_it(): void
    {
        [$teacher, $student] = [$this->user('teacher'), $this->user('student')];
        $old = LibraryItem::factory()->create(['title' => '100% real', 'created_at' => now()->subDays(2)]);
        $pending = LibraryItem::factory()->fromStudent($student)->create(['created_at' => now()->subDay()]);
        $new = LibraryItem::factory()->create(['title' => 'Otro']);

        $list = app(ListLibraryItemsAction::class);
        $this->assertSame([$new->id, $old->id], $list->execute($teacher)->pluck('id')->all());
        $this->assertSame([$new->id, $pending->id, $old->id], $list->execute($student)->pluck('id')->all());
        $this->assertSame([$old->id], $list->execute($teacher, ['q' => '0% r'])->pluck('id')->all());
        $this->assertSame([], $list->execute($teacher, ['q' => '_tro_'])->pluck('id')->all());

        $neighbors = app(ResolveLibraryNeighborsAction::class)->execute($teacher, $old);
        $this->assertSame(['previous' => $new->uuid, 'next' => null], $neighbors);
    }
}
