<?php

namespace Tests\Feature\Community;

use App\Models\User;
use App\Modules\Community\Actions\CloseForumThreadAction;
use App\Modules\Community\Actions\CreateForumPostAction;
use App\Modules\Community\Actions\CreateForumThreadAction;
use App\Modules\Community\Actions\DeleteForumThreadAction;
use App\Modules\Community\Actions\ExtendForumThreadAction;
use App\Modules\Community\Actions\UpdateForumThreadAction;
use App\Modules\Community\Models\CommunityAttachment;
use App\Modules\Community\Models\ForumPost;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Institution\Models\Institution;
use App\Modules\Project\Models\Project;
use App\Modules\Shared\Support\SchoolClock;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ForumThreadActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['www.youtube.com/oembed*' => Http::response(['title' => 'El ciclo del agua'])]);

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        Storage::fake('local');
        $this->teacher = User::factory()->create()->assignRole('teacher');
    }

    private function day(int $offset): string
    {
        return SchoolClock::today()->addDays($offset)->toDateString();
    }

    private function assertRejects(string $field, callable $callback): void
    {
        try {
            $callback();
            $this->fail("Debió rechazarse: {$field}");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    public function test_an_open_forum_keeps_audience_category_and_cover(): void
    {
        $thread = app(CreateForumThreadAction::class)->execute($this->teacher, [
            'title' => 'Ideas', 'category' => 'ideas', 'closes_on' => $this->day(4),
        ], null, [
            ['type' => 'cover', 'file' => UploadedFile::fake()->image('a.png', 100, 100)],
            ['type' => 'link', 'url' => 'https://youtu.be/dQw4w9WgXcQ'],
        ]);

        $this->assertSame('abierto', $thread->kind);
        $this->assertNull($thread->project_id);
        $this->assertSame(2, $thread->attachments()->count());
        $this->assertTrue($thread->attachments()->where('type', 'link')->value('is_youtube'));
        $this->assertSame('El ciclo del agua', $thread->attachments()->where('is_youtube', true)->value('original_filename'));
        Storage::disk('local')->assertExists($thread->attachments()->where('type', 'cover')->value('file_path'));
    }

    public function test_a_project_forum_takes_the_project_audience(): void
    {
        $project = Project::factory()->create(['created_by_user_id' => $this->teacher->id]);

        $thread = app(CreateForumThreadAction::class)->execute($this->teacher, [
            'title' => 'Dudas', 'school_grade_id' => 99, 'category' => 'ideas',
        ], $project);

        $this->assertSame('proyecto', $thread->kind);
        $this->assertNull($thread->school_grade_id);
        $this->assertNull($thread->category);
    }

    public function test_a_table_lasts_at_most_seven_days_when_creating_editing_and_extending(): void
    {
        $create = fn (int $days) => app(CreateForumThreadAction::class)->execute($this->teacher, [
            'title' => 'Mesa', 'kind' => 'mesa', 'closes_on' => $this->day($days),
        ]);

        $this->assertRejects('closes_on', fn () => $create(8));
        $this->assertRejects('closes_on', fn () => $create(-1));
        $table = $create(7);

        $this->assertRejects('closes_on', fn () => app(UpdateForumThreadAction::class)->execute($this->teacher, $table, ['title' => 'Mesa', 'closes_on' => $this->day(8)]));
        $this->assertRejects('closes_on', fn () => app(ExtendForumThreadAction::class)->execute($this->teacher, $table, $this->day(8)));
    }

    public function test_closing_blocks_posting_and_extending_reopens(): void
    {
        $thread = ForumThread::factory()->create(['project_id' => null, 'kind' => 'abierto']);

        app(CloseForumThreadAction::class)->execute($this->teacher, $thread);
        $this->assertRejects('content', fn () => app(CreateForumPostAction::class)->execute($thread, $this->teacher, ['content' => 'tarde']));

        app(ExtendForumThreadAction::class)->execute($this->teacher, $thread, $this->day(2));
        $this->assertFalse($thread->fresh()->isClosed());
    }

    public function test_a_reply_may_carry_only_attachments_but_never_more_than_four_or_a_script_link(): void
    {
        $thread = ForumThread::factory()->create(['project_id' => null, 'kind' => 'abierto']);
        $post = fn (array $data) => app(CreateForumPostAction::class)->execute($thread, $this->teacher, $data);

        $saved = $post(['links' => ['https://example.org']]);
        $this->assertSame('', $saved->content);
        $this->assertSame(1, $saved->attachments()->count());

        $this->assertRejects('content', fn () => $post(['content' => '']));
        $this->assertRejects('links', fn () => $post(['links' => ['javascript:alert(1)']]));
        $this->assertRejects('photos', fn () => $post(['links' => array_fill(0, 5, 'https://example.org')]));
        $this->assertRejects('files', fn () => $post(['documents' => [UploadedFile::fake()->createWithContent('falso.pdf', 'no soy un pdf')]]));

        $this->assertSame(1, ForumPost::count());
        $this->assertSame(1, CommunityAttachment::count());
    }

    public function test_deleting_keeps_everything_in_the_database(): void
    {
        $thread = ForumThread::factory()->create(['project_id' => null, 'kind' => 'abierto']);
        ForumPost::factory()->create(['forum_thread_id' => $thread->id]);

        app(DeleteForumThreadAction::class)->execute($this->teacher, $thread);

        $this->assertSoftDeleted($thread);
        $this->assertSame(1, ForumPost::count());
    }
}
