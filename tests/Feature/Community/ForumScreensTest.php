<?php

namespace Tests\Feature\Community;

use App\Livewire\Community\ForumIndex;
use App\Livewire\Community\ForumShow;
use App\Livewire\Community\ForumThreadForm;
use App\Livewire\Community\TableIndex;
use App\Models\User;
use App\Modules\Community\Models\CommunityAttachment;
use App\Modules\Community\Models\ForumPost;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Shared\Support\SchoolClock;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ForumScreensTest extends TestCase
{
    use RefreshDatabase;

    private SchoolGrade $grade;

    private User $teacher;

    private User $student;

    private User $outsider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        Storage::fake('local');

        $this->grade = SchoolGrade::factory()->create(['cycle_id' => Cycle::factory()->create()->id]);
        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->student = User::factory()->create(['school_grade_id' => $this->grade->id])->assignRole('student');
        $this->outsider = User::factory()->create(['school_grade_id' => SchoolGrade::factory()->create()->id])->assignRole('student');
    }

    private function forum(array $attributes = []): ForumThread
    {
        return ForumThread::factory()->create($attributes + [
            'project_id' => null, 'kind' => 'abierto', 'created_by' => $this->teacher->id,
            'school_grade_id' => $this->grade->id, 'title' => 'Foro del agua',
        ]);
    }

    private function table(array $attributes = []): ForumThread
    {
        return $this->forum($attributes + ['kind' => 'mesa', 'school_grade_id' => null, 'title' => 'Mesa del planeta', 'closes_on' => SchoolClock::today()->addDays(5)->toDateString()]);
    }

    public function test_secretaries_and_parents_stay_out_of_forums_and_tables(): void
    {
        $thread = $this->forum();
        $parent = User::factory()->create()->assignRole('parent');
        $secretary = User::factory()->create()->assignRole('secretary');

        foreach (['/foros', '/mesas'] as $url) {
            $this->actingAs($secretary)->get($url)->assertForbidden();
        }

        // El acudiente entra a /foros solo por las publicaciones de directivos.
        $this->actingAs($parent)->get('/foros')->assertOk()->assertDontSee($thread->title);
        $this->actingAs($parent)->get('/foros/'.$thread->uuid)->assertForbidden();
        $this->actingAs($parent)->get('/mesas')->assertForbidden();
    }

    public function test_every_role_opens_its_lists_and_threads(): void
    {
        $thread = $this->forum();
        $table = $this->table();
        ForumPost::factory()->create(['forum_thread_id' => $thread->id, 'user_id' => $this->student->id, 'content' => 'Mi idea']);
        $rector = User::factory()->create()->assignRole('rector');

        foreach ([$this->teacher, $this->student, $rector] as $person) {
            $this->actingAs($person)->get('/foros')->assertOk();
            $this->actingAs($person)->get('/foros/'.$thread->uuid)->assertOk()->assertSee('Mi idea');
            $this->actingAs($person)->get('/mesas')->assertOk()->assertSee('Mesa del planeta');
            $this->actingAs($person)->get('/mesas/'.$table->uuid)->assertOk();
        }

        $this->actingAs($this->student)->get('/foros')->assertSee('Foro del agua');
        $this->actingAs($this->outsider)->get('/foros')->assertDontSee('Foro del agua');
        $this->actingAs($this->outsider)->get('/foros/'.$thread->uuid)->assertForbidden();
    }

    public function test_a_thread_opened_with_the_wrong_url_goes_to_its_own(): void
    {
        $table = $this->table();

        $this->actingAs($this->student)->get('/foros/'.$table->uuid)->assertRedirect('/mesas/'.$table->uuid);
    }

    public function test_the_teacher_creates_a_forum_and_a_student_cannot(): void
    {
        $this->actingAs($this->teacher);

        Livewire::test(ForumThreadForm::class)
            ->set('category', 'ideas')->set('title', 'Lluvia de ideas')->set('description', 'Cuenta la tuya')
            ->set('closesOn', SchoolClock::today()->addDays(3)->toDateString())
            ->set('gradeId', (string) $this->grade->id)
            ->set('cover', UploadedFile::fake()->image('portada.png', 200, 200))
            ->call('save')
            ->assertHasNoErrors()->assertRedirect();

        $thread = ForumThread::where('title', 'Lluvia de ideas')->firstOrFail();
        $this->assertSame($this->grade->id, $thread->school_grade_id);
        $this->assertSame(1, $thread->attachments()->where('type', 'cover')->count());

        Livewire::actingAs($this->student)->test(ForumThreadForm::class)->assertForbidden();
    }

    public function test_only_the_author_or_a_moderator_manages_the_forum(): void
    {
        $thread = $this->forum();
        $post = ForumPost::factory()->create(['forum_thread_id' => $thread->id, 'user_id' => $this->student->id]);

        Livewire::actingAs($this->student)->test(ForumShow::class, ['thread' => $thread])
            ->call('askHide', $post->id)->assertForbidden();
        Livewire::actingAs($this->student)->test(ForumShow::class, ['thread' => $thread])
            ->call('closeThread')->assertForbidden();
        Livewire::actingAs(User::factory()->create()->assignRole('teacher'))->test(ForumShow::class, ['thread' => $thread])
            ->assertForbidden();

        Livewire::actingAs($this->teacher)->test(ForumShow::class, ['thread' => $thread])
            ->call('askHide', $post->id)->call('hidePost')
            ->call('ask', 'close')->call('closeThread')
            ->assertSee('Este foro ya cerró');

        $this->assertTrue($post->fresh()->is_hidden);
        $this->assertNotNull($thread->fresh()->closed_at);

        Livewire::actingAs($this->teacher)->test(ForumIndex::class)->call('askDelete', $thread->uuid)->call('delete');
        $this->assertSoftDeleted($thread);
    }

    public function test_a_student_posts_with_a_photo_and_a_link_and_the_link_shows_its_domain(): void
    {
        $thread = $this->forum();

        Livewire::actingAs($this->student)->test(ForumShow::class, ['thread' => $thread])
            ->set('content', 'Miren esto')
            ->set('uploads', [UploadedFile::fake()->image('foto.jpg', 100, 100)])
            ->set('link', 'https://es.wikipedia.org/wiki/Agua')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSee('es.wikipedia.org');

        $post = ForumPost::firstOrFail();
        $this->assertSame(1, $post->photos()->count());
        $this->assertSame(1, $post->attachments()->count());
    }

    public function test_a_chosen_file_can_be_removed_before_sending(): void
    {
        $thread = $this->forum();

        Livewire::actingAs($this->student)->test(ForumShow::class, ['thread' => $thread])
            ->set('uploads', [UploadedFile::fake()->image('foto.jpg', 100, 100)])
            ->call('discardUpload', 0)
            ->assertSet('uploads', []);

        // "removeUpload" es un nombre reservado de $wire: el botón no puede llamarlo.
        $this->assertStringNotContainsString('removeUpload(', file_get_contents(resource_path('views/components/portal/reply-box.blade.php')));
    }

    public function test_attachments_follow_the_thread_permissions_and_disappear_when_deleted(): void
    {
        $thread = $this->forum();
        Storage::disk('local')->put('community/a.jpg', 'x');
        $attachment = CommunityAttachment::create([
            'attachable_type' => 'forum_thread', 'attachable_id' => $thread->id, 'type' => 'cover',
            'file_disk' => 'local', 'file_path' => 'community/a.jpg', 'original_filename' => 'a.jpg',
        ]);
        $url = route('community.attachments.show', $attachment);

        $this->actingAs($this->student)->get($url)->assertOk();
        $this->actingAs($this->outsider)->get($url)->assertForbidden();

        $thread->delete();
        $this->actingAs($this->student)->get($url)->assertNotFound();
    }

    public function test_the_teacher_opens_the_first_table_and_the_student_sees_the_list(): void
    {
        $this->table();

        Livewire::actingAs($this->teacher)->test(TableIndex::class)->assertSee('Aportes de la comunidad');
        Livewire::actingAs($this->student)->test(TableIndex::class)->assertSee('Participar')->assertDontSee('Crear mesa interactiva');
    }

    public function test_the_list_does_not_grow_in_queries_with_more_forums(): void
    {
        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            Livewire::actingAs($this->student)->test(ForumIndex::class);
            $total = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $total;
        };

        $this->forum();
        $one = $count();
        ForumThread::factory()->count(5)->create(['project_id' => null, 'kind' => 'abierto', 'created_by' => $this->teacher->id, 'school_grade_id' => $this->grade->id]);

        $this->assertLessThanOrEqual($one + 1, $count());
    }
}
