<?php

namespace Tests\Feature\Directory;

use App\Models\User;
use App\Modules\Communication\Actions\ResolveSchoolEventRecipientsAction;
use App\Modules\Communication\Notifications\EvaluationReceived;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InactiveAndNoEmailEffectsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
    }

    public function test_a_parent_whose_only_child_of_the_grade_is_inactive_neither_sees_nor_receives_the_event(): void
    {
        $grade = SchoolGrade::factory()->create();
        $student = User::factory()->create(['school_grade_id' => $grade->id, 'is_active' => false])->assignRole('student');
        $parent = User::factory()->create()->assignRole('parent');
        $parent->children()->attach($student->id, ['relationship' => 'madre']);
        $event = SchoolEvent::factory()->create(['for_teachers' => false, 'for_families' => true, 'for_students' => false]);
        $event->grades()->attach($grade->id);

        $this->assertFalse(SchoolEvent::visibleTo($parent)->whereKey($event->id)->exists());
        $this->assertFalse($parent->can('view', $event));
        $this->assertFalse(app(ResolveSchoolEventRecipientsAction::class)->execute($event)->whereKey($parent->id)->exists());
    }

    public function test_the_mail_channel_sends_nothing_to_an_account_without_email(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => null])->assignRole('student');

        $notification = new class extends Notification
        {
            public function toMail(object $notifiable): MailMessage
            {
                return (new MailMessage)->line('hola');
            }
        };

        app(MailChannel::class)->send($user, $notification);

        Mail::assertNothingSent();
        $this->assertContains('mail', (new \ReflectionClass(EvaluationReceived::class))->newInstanceWithoutConstructor()->via($user));
    }
}
