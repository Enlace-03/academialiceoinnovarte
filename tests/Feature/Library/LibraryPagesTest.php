<?php

namespace Tests\Feature\Library;

use App\Livewire\Library\LibraryItemForm;
use App\Livewire\Library\LibraryItemShow;
use App\Livewire\Library\LibraryList;
use App\Modules\Library\Models\LibraryItem;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class LibraryPagesTest extends LibraryTestCase
{
    public function test_every_page_renders_for_every_role(): void
    {
        $student = $this->user('student');
        $items = [
            LibraryItem::factory()->pdf()->create(),
            LibraryItem::factory()->create(['type' => 'video', 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'for_families' => true, 'for_students' => true]),
            LibraryItem::factory()->create(['type' => 'cancion', 'url' => null, 'file_path' => 'library/c.mp3', 'mime_type' => 'audio/mpeg', 'lyrics' => 'la la', 'for_students' => true, 'for_families' => true]),
            LibraryItem::factory()->create(['type' => 'imagen', 'url' => null, 'file_path' => 'library/i.jpg', 'mime_type' => 'image/jpeg', 'for_students' => true, 'for_families' => true]),
            LibraryItem::factory()->create(['for_students' => true, 'for_families' => true]),
        ];
        $items[0]->update(['for_students' => true, 'for_families' => true]);

        foreach (['student', 'parent', 'teacher', 'rector'] as $role) {
            $this->actingAs($role === 'student' ? $student : $this->user($role));
            $this->get(route('portal.library'))->assertOk();
            $this->get(route('portal.library', ['q' => $items[0]->title]))->assertOk()->assertSee($items[0]->title);

            foreach (['documentos', 'videos', 'canciones', 'imagenes', 'links'] as $slug) {
                $this->get(route('portal.library.list', $slug))->assertOk();
            }

            foreach ($items as $item) {
                $this->get(route('portal.library.show', $item->uuid))->assertOk();
            }
        }
    }

    public function test_access(): void
    {
        $item = LibraryItem::factory()->create(['for_students' => false]);

        $this->get(route('portal.library'))->assertRedirect(route('login'));
        $this->actingAs($this->user('secretary'))->get(route('portal.library'))->assertForbidden();

        $this->actingAs($this->user('student'));
        $this->get(route('portal.library.show', $item->uuid))->assertNotFound();
        $this->get(route('portal.library.show', 'no-existe'))->assertNotFound();
        $this->get(route('portal.library.review'))->assertForbidden();
    }

    public function test_a_parent_never_receives_another_students_name(): void
    {
        $student = $this->user('student', ['name' => 'Nombre Secreto']);
        $item = LibraryItem::factory()->fromStudent($student, 'publicado')->create(['for_families' => true]);
        $this->actingAs($this->user('parent'));

        foreach ([route('portal.library.list', 'links'), route('portal.library.show', $item->uuid), route('portal.library', ['q' => $item->title])] as $url) {
            $this->assertStringNotContainsString('Secreto', $this->get($url)->assertOk()->getContent());
        }
    }

    public function test_manual_calls_are_rejected(): void
    {
        $item = LibraryItem::factory()->create(['for_students' => true]);
        $this->actingAs($this->user('student'));

        Livewire::test(LibraryList::class, ['categoria' => 'links'])->call('edit', $item->uuid)->assertForbidden();
        Livewire::test(LibraryList::class, ['categoria' => 'links'])->call('askDelete', $item->uuid)->assertForbidden();
        Livewire::test(LibraryItemShow::class, ['item' => $item->uuid])->call('approve')->assertForbidden();

        $this->actingAs($this->user('parent'));
        Livewire::test(LibraryList::class, ['categoria' => 'links'])->call('create')->assertForbidden();
        $this->assertDatabaseHas('library_items', ['id' => $item->id, 'deleted_at' => null]);
    }

    public function test_upload_through_the_form(): void
    {
        $this->actingAs($this->user('student'));

        Livewire::test(LibraryItemForm::class)->set('upload', $this->pdf('Mi trabajo.pdf'))
            ->assertSet('title', 'Mi trabajo')->call('save')->assertHasNoErrors()->assertDispatched('library-saved', message: 'Lo enviamos a revisión.');

        $this->assertDatabaseHas('library_items', ['title' => 'Mi trabajo', 'status' => 'en_revision']);

        Livewire::test(LibraryItemForm::class)->set('type', 'link')->set('title', 'x')->set('url', 'javascript:alert(1)')
            ->set('forTeachers', false)->set('forStudents', false)->call('save')->assertHasErrors(['url', 'audience']);
    }

    public function test_review_and_delete_from_the_item_page(): void
    {
        $student = $this->user('student');
        $item = LibraryItem::factory()->fromStudent($student)->create(['title' => '<script>alert(1)</script>']);
        $teacher = $this->user('teacher');
        $this->actingAs($teacher)->get(route('portal.library.show', $item->uuid))->assertDontSee('<script>alert(1)</script>', false);

        Livewire::test(LibraryItemShow::class, ['item' => $item->uuid])->set('rejecting', true)->call('reject')->assertHasErrors('note')
            ->set('note', 'Falta la fuente')->call('reject')->assertRedirect(route('portal.library.review'));
        $this->assertSame('no_aprobado', $item->fresh()->status);

        $own = LibraryItem::factory()->create(['created_by_user_id' => $teacher->id]);
        Livewire::test(LibraryItemShow::class, ['item' => $own->uuid])->call('askDelete', $own->uuid)->call('delete')
            ->assertRedirect(route('portal.library.list', 'links'));
        $this->assertSoftDeleted($own);
    }

    public function test_only_the_version_on_screen_is_approved(): void
    {
        $item = LibraryItem::factory()->fromStudent($this->user('student'))->create();
        $this->actingAs($this->user('teacher'));
        $page = Livewire::test(LibraryItemShow::class, ['item' => $item->uuid]);

        $item->update(['url' => 'https://otra.example/cosa']);
        $page->call('approve')->assertHasErrors('review')->assertNoRedirect();
        $this->assertSame('en_revision', $item->fresh()->status);

        // El error vuelve a dibujar la página con lo nuevo: ahora sí lo vio.
        $page->assertSee('otra.example')->call('approve')->assertHasNoErrors();
        $this->assertSame('publicado', $item->fresh()->status);
    }

    public function test_a_file_name_does_not_reveal_another_familys_child(): void
    {
        $student = $this->user('student');
        Storage::disk('local')->put('library/a.pdf', '%PDF-1.4');
        $item = LibraryItem::factory()->fromStudent($student)->create([
            'type' => 'documento', 'title' => 'Aves', 'status' => 'publicado', 'for_families' => true, 'url' => null,
            'file_path' => 'library/a.pdf', 'mime_type' => 'application/pdf', 'original_filename' => 'Tarea Secreto.pdf',
        ]);
        $download = route('library.file', $item->uuid).'?descargar=1';

        $this->actingAs($this->user('parent'));
        $this->get(route('portal.library.show', $item->uuid))->assertOk()->assertDontSee('Secreto')->assertSee('Aves.pdf');
        $this->assertStringNotContainsString('Secreto', $this->get($download)->assertOk()->headers->get('Content-Disposition'));

        $this->actingAs($student)->get(route('portal.library.show', $item->uuid))->assertSee('Tarea Secreto.pdf');
    }
}
