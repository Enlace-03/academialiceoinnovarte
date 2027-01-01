<?php

namespace Tests\Feature\Library;

use App\Modules\Library\Models\LibraryItem;
use Illuminate\Support\Facades\Storage;

class LibraryFileRouteTest extends LibraryTestCase
{
    private function item(array $attributes = []): LibraryItem
    {
        $item = LibraryItem::factory()->pdf()->create($attributes);
        Storage::disk('local')->put($item->file_path, "%PDF-1.4\n".str_repeat('0123456789', 30));

        return $item;
    }

    private function url(LibraryItem $item, string $query = ''): string
    {
        return route('library.file', $item->uuid).$query;
    }

    public function test_guest_and_outsiders(): void
    {
        $item = $this->item(['for_students' => false, 'for_teachers' => true]);

        $this->get($this->url($item))->assertRedirect(route('login'));
        $this->actingAs($this->user('student'))->get($this->url($item))->assertForbidden();
        $this->actingAs($this->user('teacher'))->get($this->url($item))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
    }

    public function test_pending_and_deleted(): void
    {
        $pending = $this->item(['status' => 'en_revision', 'author_kind' => 'estudiante']);
        $this->actingAs($this->user('student'))->get($this->url($pending))->assertForbidden();

        $deleted = $this->item();
        $deleted->delete();
        $this->actingAs($this->user('teacher'))->get($this->url($deleted))->assertNotFound();
    }

    public function test_range_and_download(): void
    {
        $this->actingAs($this->user('teacher'));
        $item = $this->item();

        $this->get($this->url($item), ['Range' => 'bytes=0-99'])->assertStatus(206)->assertHeader('Content-Length', '100');
        $this->assertStringContainsString('attachment', $this->get($this->url($item, '?descargar=1'))->headers->get('Content-Disposition'));

        $office = $this->item(['mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'original_filename' => 'a.docx']);
        $this->assertStringContainsString('attachment', $this->get($this->url($office))->headers->get('Content-Disposition'));
    }
}
