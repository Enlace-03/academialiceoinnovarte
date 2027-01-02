<?php

namespace Tests\Feature\Assessment;

use App\Livewire\Agenda\AgendaNoteForm;
use App\Livewire\Agenda\AgendaPage;
use App\Livewire\Shared\NotificationBell;
use App\Models\User;
use App\Modules\Assessment\Actions\ConfirmAgendaNoteAction;
use App\Modules\Assessment\Actions\ListAgendaNotesAction;
use App\Modules\Assessment\Actions\MarkAgendaNoteReadAction;
use App\Modules\Assessment\Actions\SendAgendaNoteAction;
use App\Modules\Assessment\Actions\WithdrawAgendaNoteAction;
use App\Modules\Assessment\Models\Observation;
use App\Modules\Communication\Actions\SendAgendaConfirmationRemindersAction;
use App\Modules\Communication\Notifications\AgendaNoteMail;
use App\Modules\Communication\Notifications\AgendaNoteReceived;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    private SchoolGrade $fifth;

    private SchoolGrade $sixth;

    private User $teacher;

    private User $colleague;

    private User $rector;

    private User $coordinator;

    private User $student;

    private User $parent;

    private User $otherParent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Institution::factory()->create();
        $this->fifth = SchoolGrade::factory()->create(['level' => 5]);
        $this->sixth = SchoolGrade::factory()->create(['level' => 6]);

        $this->teacher = $this->user('teacher');
        $this->colleague = $this->user('teacher');
        $this->rector = $this->user('rector');
        $this->coordinator = $this->user('coordinator');
        $this->student = $this->user('student', ['school_grade_id' => $this->fifth->id, 'name' => 'Sofía Gómez']);
        $this->parent = $this->user('parent');
        $this->otherParent = $this->user('parent');
        $this->parent->children()->attach($this->student->id, ['relationship' => 'madre', 'is_primary_contact' => true]);

        foreach ([$this->teacher, $this->colleague] as $teacher) {
            TeacherGradeAssignment::factory()->create(['user_id' => $teacher->id, 'school_grade_id' => $this->fifth->id]);
        }
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function send(array $data = [], ?User $author = null, ?User $student = null): Observation
    {
        return app(SendAgendaNoteAction::class)->execute($author ?? $this->teacher, $student ?? $this->student,
            $data + ['type' => 'felicitacion', 'content' => 'Trabajó muy bien']);
    }

    public function test_who_can_send_to_whom(): void
    {
        $stranger = $this->user('student', ['school_grade_id' => $this->sixth->id]);
        $send = [Observation::class, $this->student];

        $this->assertTrue($this->teacher->can('send', $send));
        $this->assertTrue($this->rector->can('send', $send));
        $this->assertTrue($this->rector->can('send', [Observation::class, $stranger]));
        $this->assertFalse($this->teacher->can('send', [Observation::class, $stranger]));
        $this->assertFalse($this->coordinator->can('send', $send));
        $this->assertFalse($this->user('secretary')->can('send', $send));
        $this->assertFalse($this->parent->can('send', $send));

        $this->expectException(AuthorizationException::class);
        $this->send(student: $stranger);
    }

    public function test_who_can_see_a_sent_note_and_who_cannot_see_an_internal_one(): void
    {
        $note = $this->send();
        $internal = Observation::factory()->create(['teacher_id' => $this->teacher->id, 'student_id' => $this->student->id]);

        foreach ([$this->teacher, $this->rector, $this->coordinator, $this->student, $this->parent] as $viewer) {
            $this->assertTrue($viewer->can('view', $note));
        }

        foreach ([$this->colleague, $this->otherParent, $this->user('student'), $this->user('secretary')] as $viewer) {
            $this->assertFalse($viewer->can('view', $note));
        }

        $this->assertFalse($this->student->can('view', $internal));
        $this->assertFalse($this->parent->can('view', $internal));

        Livewire::actingAs($this->parent)->test(AgendaPage::class)->assertDontSee($internal->content);
        $this->actingAs($this->parent)->get(route('portal.agenda.show', $internal->uuid))->assertNotFound();
        $this->actingAs($this->otherParent)->get(route('portal.agenda.show', $note->uuid))->assertForbidden();
        $this->actingAs($this->user('secretary'))->get(route('portal.agenda'))->assertForbidden();

        Livewire::actingAs($this->colleague)->test(AgendaPage::class)->assertDontSee('Trabajó muy bien')
            ->call('open', $note->uuid)->assertForbidden();
    }

    public function test_a_sent_note_is_not_edited_or_deleted(): void
    {
        $note = $this->send();

        $this->assertFalse($this->teacher->can('update', $note));
        $this->assertFalse($this->rector->can('delete', $note));
    }

    public function test_a_call_needs_commitments(): void
    {
        $this->send(['type' => 'recordatorio']);

        $this->expectException(ValidationException::class);
        $this->send(['type' => 'llamado']);
    }

    public function test_the_teacher_withdraws_only_while_unread_and_rectoria_always(): void
    {
        $note = $this->send();
        app(MarkAgendaNoteReadAction::class)->execute($note, $this->parent);

        $this->assertFalse($this->teacher->can('withdraw', $note));
        app(WithdrawAgendaNoteAction::class)->execute($note, $this->rector);

        $this->assertSoftDeleted($note);
        $this->actingAs($this->parent)->get(route('portal.agenda.show', $note->uuid))->assertNotFound();

        $unread = $this->send();
        app(WithdrawAgendaNoteAction::class)->execute($unread, $this->teacher);
        $this->assertSoftDeleted($unread);
    }

    public function test_staff_are_not_counted_as_readers_and_confirming_keeps_the_first_date(): void
    {
        $note = $this->send(['type' => 'llamado', 'recommendations' => 'Conversar en casa']);
        app(MarkAgendaNoteReadAction::class)->execute($note, $this->teacher);
        app(MarkAgendaNoteReadAction::class)->execute($note, $this->rector);
        $this->assertSame(0, $note->reads()->count());

        app(ConfirmAgendaNoteAction::class)->execute($note, $this->parent);
        $first = $note->reads()->first()->confirmed_at;
        $this->travel(1)->hour();
        app(ConfirmAgendaNoteAction::class)->execute($note, $this->parent);

        $this->assertEquals($first, $note->reads()->first()->confirmed_at);
        $this->assertSame(0, app(ListAgendaNotesAction::class)->pending($this->parent));
        $this->assertSame(1, app(ListAgendaNotesAction::class)->pending($this->student));
    }

    public function test_a_guardian_never_sees_whether_the_other_one_read_it(): void
    {
        $this->otherParent->children()->attach($this->student->id, ['relationship' => 'padre', 'is_primary_contact' => false]);
        $note = $this->send(['type' => 'llamado', 'recommendations' => 'Conversar en casa']);
        app(ConfirmAgendaNoteAction::class)->execute($note, $this->parent);

        Livewire::actingAs($this->otherParent)->test(AgendaPage::class)->assertSee('Sin leer')->assertDontSee('Confirmada');
        Livewire::actingAs($this->teacher)->test(AgendaPage::class)->assertSee('Confirmada por el acudiente');
    }

    public function test_the_screens_show_the_note_to_the_family_and_mark_it_read(): void
    {
        $note = $this->send(['type' => 'llamado', 'recommendations' => 'Conversar en casa']);

        Livewire::actingAs($this->parent)->test(AgendaPage::class)
            ->call('open', $note->uuid)->assertSee('Conversar en casa')->assertSee('Confirmar que lo leí')
            ->call('confirm')->assertSee('Lo confirmaste el');

        $this->assertSame(1, $note->reads()->count());

        foreach ([$this->student, $this->teacher, $this->rector, $this->coordinator] as $viewer) {
            $this->actingAs($viewer)->get(route('portal.agenda.show', $note->uuid))->assertOk()->assertSee('Conversar en casa');
        }
    }

    public function test_the_form_sends_and_asks_before_discarding(): void
    {
        Livewire::actingAs($this->teacher)->test(AgendaNoteForm::class)
            ->call('show')->set('grade', (string) $this->fifth->id)->assertSee('Sofía Gómez')
            ->set('student', $this->student->uuid)->set('content', 'Muy atenta')
            ->call('askClose')->assertSet('discarding', true)->assertSet('open', true)
            ->call('keepWriting')->call('send')->assertHasNoErrors()->assertSee('Tu nota fue enviada');

        $this->assertSame($this->fifth->id, Observation::query()->shared()->sole()->school_grade_id);

        Livewire::actingAs($this->coordinator)->test(AgendaNoteForm::class)->call('show')->assertForbidden();
    }

    public function test_a_student_without_guardian_gets_a_warning(): void
    {
        $alone = $this->user('student', ['school_grade_id' => $this->fifth->id]);

        Livewire::actingAs($this->teacher)->test(AgendaNoteForm::class, ['para' => $alone->uuid])
            ->assertSee('no tiene acudiente registrado')
            ->set('content', 'Bien')->call('send')->assertSee('Le llegó una notificación al estudiante.');
    }

    public function test_the_grade_of_the_note_does_not_change(): void
    {
        $note = $this->send();
        $this->student->update(['school_grade_id' => $this->sixth->id]);

        $this->assertSame($this->fifth->id, $note->fresh()->school_grade_id);
        $this->assertTrue($this->teacher->can('view', $note));
        $this->assertFalse($this->teacher->can('send', [Observation::class, $this->student->fresh()]));
    }

    public function test_bell_and_mail_reach_the_family_without_the_text(): void
    {
        Notification::fake();
        $inactive = $this->user('parent', ['is_active' => false]);
        $inactive->children()->attach($this->student->id, ['relationship' => 'padre', 'is_primary_contact' => false]);

        $this->send(['type' => 'llamado', 'content' => 'Texto reservado', 'recommendations' => 'Conversar en casa']);

        Notification::assertSentTo([$this->student, $this->parent], AgendaNoteReceived::class);
        Notification::assertSentTo($this->parent, AgendaNoteMail::class, function (AgendaNoteMail $mail): bool {
            $text = json_encode($mail->toMail($this->parent)->toArray());

            return ! str_contains($text, 'Texto reservado') && ! str_contains($text, 'Conversar')
                && ! str_contains($text, 'Llamado') && str_contains($text, 'Sof');
        });
        Notification::assertNotSentTo($this->student, AgendaNoteMail::class);
        Notification::assertNotSentTo($inactive, AgendaNoteReceived::class);
    }

    public function test_the_bell_shows_the_note_and_opening_it_marks_it_read(): void
    {
        $note = $this->send();

        Livewire::actingAs($this->parent)->test(NotificationBell::class)->call('toggle')->call('setFilter', 'agenda')
            ->assertSee('envió una nota sobre Sofía');
        app(MarkAgendaNoteReadAction::class)->execute($note, $this->parent);

        $this->assertSame(0, $this->parent->unreadNotifications()->count());
    }

    public function test_one_reminder_for_an_unconfirmed_call(): void
    {
        $call = ['type' => 'llamado', 'recommendations' => 'Conversar en casa'];
        $pending = $this->send($call);
        $confirmed = $this->send($call);
        $withdrawn = $this->send($call);
        app(ConfirmAgendaNoteAction::class)->execute($confirmed, $this->parent);
        app(WithdrawAgendaNoteAction::class)->execute($withdrawn, $this->rector);
        $this->send();

        $action = app(SendAgendaConfirmationRemindersAction::class);
        $this->assertSame(0, $action->execute());

        Notification::fake();
        $this->travel(4)->days();

        $this->assertSame(1, $action->execute());
        $this->assertSame(0, $action->execute());
        Notification::assertSentToTimes($this->parent, AgendaNoteMail::class, 1);
        $this->assertNotNull($pending->fresh()->confirm_reminded_at);
    }

    public function test_an_attachment_opens_only_for_who_can_see_the_note(): void
    {
        Storage::fake('local');
        $note = $this->send(['files' => [UploadedFile::fake()->image('foto.jpg')], 'link' => 'https://ejemplo.test/apoyo']);
        $url = route('community.attachments.show', $note->attachments()->where('type', 'photo')->sole());

        $this->actingAs($this->parent)->get($url)->assertOk();
        $this->actingAs($this->otherParent)->get($url)->assertForbidden();
        $this->actingAs($this->colleague)->get($url)->assertForbidden();

        app(WithdrawAgendaNoteAction::class)->execute($note, $this->rector);
        $this->actingAs($this->parent)->get($url)->assertNotFound();
    }

    public function test_links_and_markup_are_not_executed(): void
    {
        $note = $this->send(['content' => '<script>alert(1)</script>']);

        Livewire::actingAs($this->parent)->test(AgendaPage::class)->call('open', $note->uuid)
            ->assertDontSeeHtml('<script>alert(1)</script>');

        $this->expectException(ValidationException::class);
        $this->send(['link' => 'javascript:alert(1)']);
    }

    public function test_the_list_uses_the_same_queries_with_three_and_fifteen_notes(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::actingAs($this->teacher)->test(AgendaPage::class);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        foreach (range(1, 3) as $i) {
            $this->send();
        }
        $count();
        $three = $count();

        foreach (range(1, 12) as $i) {
            $this->send();
        }

        $this->assertSame($three, $count());
    }

    public function test_menu_dashboard_and_profile_lead_to_the_agenda(): void
    {
        $this->send();

        foreach ([$this->teacher, $this->rector, $this->student, $this->parent] as $user) {
            $this->actingAs($user)->get('/')->assertOk()->assertSee('Agenda estudiantil');
        }

        $this->actingAs($this->parent)->get('/')->assertOk()->assertSee('Tienes una nota pendiente en la agenda');
        $this->actingAs($this->teacher)->get(route('portal.students.show', $this->student))->assertOk()->assertSee('Nueva nota');
        $this->actingAs($this->rector)->get(route('portal.students.show', $this->student))->assertOk()->assertSee('Editar')->assertSee('Ver agenda');
    }
}
