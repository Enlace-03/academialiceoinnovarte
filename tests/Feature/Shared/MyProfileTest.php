<?php

namespace Tests\Feature\Shared;

use App\Livewire\Shared\MyProfile;
use App\Livewire\Shared\NotificationBell;
use App\Models\User;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class MyProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
    }

    private function student(int $cycleOrder, array $attributes = []): User
    {
        $cycle = Cycle::factory()->create(['order' => $cycleOrder]);
        $grade = SchoolGrade::factory()->create(['cycle_id' => $cycle->id]);

        return User::factory()->create(['school_grade_id' => $grade->id, ...$attributes])->assignRole('student');
    }

    public function test_the_profile_does_not_show_the_email(): void
    {
        $user = User::factory()->create(['email' => 'privado@ejemplo.test'])->assignRole('parent');

        $this->actingAs($user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertDontSee('privado@ejemplo.test');
    }

    public function test_password_change_validates_and_saves(): void
    {
        $user = User::factory()->create(['password' => Hash::make('actual1234')])->assignRole('parent');

        Livewire::actingAs($user)->test(MyProfile::class)
            ->set('currentPassword', 'incorrecta1')
            ->set('newPassword', 'nueva12345')
            ->set('newPassword_confirmation', 'nueva12345')
            ->call('changePassword')
            ->assertHasErrors('currentPassword')
            ->set('currentPassword', 'actual1234')
            ->set('newPassword', 'corta')
            ->set('newPassword_confirmation', 'corta')
            ->call('changePassword')
            ->assertHasErrors('newPassword')
            ->set('newPassword', 'nueva12345')
            ->set('newPassword_confirmation', 'nueva12345')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('nueva12345', $user->fresh()->password));
    }

    public function test_password_attempts_are_limited(): void
    {
        $user = User::factory()->create()->assignRole('parent');
        $component = Livewire::actingAs($user)->test(MyProfile::class)->call('open', 'clave');

        for ($i = 0; $i < 5; $i++) {
            $component->set('currentPassword', 'mala12345')->set('newPassword', 'nueva12345')
                ->set('newPassword_confirmation', 'nueva12345')->call('changePassword');
        }

        $component->call('changePassword')->assertSee('Demasiados intentos');
    }

    public function test_a_delivered_session_cannot_change_photo_or_password(): void
    {
        $student = $this->student(3);
        session(['active_grant_id' => 1]);

        foreach (['changePassword', 'savePhoto', 'removePhoto'] as $action) {
            Livewire::actingAs($student)->test(MyProfile::class)->call($action)->assertForbidden();
        }
    }

    public function test_an_older_student_uploads_their_photo(): void
    {
        $student = $this->student(3);

        Livewire::actingAs($student)->test(MyProfile::class)
            ->set('photo', UploadedFile::fake()->image('foto.jpg', 600, 600))
            ->call('savePhoto')
            ->assertHasNoErrors();

        $this->assertTrue($student->fresh()->hasPhoto());
        $this->actingAs($student)->get(route('profile.photo', $student))->assertOk();
    }

    public function test_early_cycle_and_blocked_students_cannot_upload(): void
    {
        foreach ([$this->student(1), $this->student(4, ['photo_upload_blocked' => true])] as $student) {
            Livewire::actingAs($student)->test(MyProfile::class)
                ->set('photo', UploadedFile::fake()->image('foto.jpg'))
                ->call('savePhoto')
                ->assertForbidden();

            $this->assertFalse($student->fresh()->hasPhoto());
        }
    }

    public function test_the_account_menu_offers_the_photo_only_to_who_can_change_it(): void
    {
        $photoUrl = route('profile.show', ['ventana' => 'foto']);

        $this->actingAs($this->student(3))->get(route('profile.show'))->assertSee($photoUrl);
        $this->actingAs($this->student(1))->get(route('profile.show'))->assertOk()->assertDontSee($photoUrl);
    }

    public function test_password_rules_are_explained_in_spanish(): void
    {
        $user = User::factory()->create()->assignRole('parent');
        $component = Livewire::actingAs($user)->test(MyProfile::class)->call('open', 'clave')->set('currentPassword', 'password');

        foreach (['solamenteletras' => 'Incluye al menos un número.', '1234567890' => 'Incluye al menos una letra.'] as $password => $message) {
            $component->set('newPassword', (string) $password)->set('newPassword_confirmation', (string) $password)
                ->call('changePassword')->assertSee($message);
        }
    }

    public function test_a_non_image_is_rejected(): void
    {
        $user = User::factory()->create()->assignRole('teacher');

        Livewire::actingAs($user)->test(MyProfile::class)
            ->set('photo', UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'))
            ->call('savePhoto')
            ->assertHasErrors('photo');
    }

    public function test_another_familys_member_cannot_see_the_photo(): void
    {
        $student = $this->student(3, ['photo_disk' => 'local', 'photo_path' => 'student-photos/x.jpg']);
        $other = User::factory()->create()->assignRole('parent');

        $this->actingAs($other)->get(route('profile.photo', $student))->assertForbidden();
    }

    public function test_the_bell_shows_both_formats_only_for_its_owner(): void
    {
        $teacher = User::factory()->create()->assignRole('teacher');
        $other = User::factory()->create()->assignRole('teacher');

        foreach ([
            [$teacher, ['format' => 'filament', 'title' => 'Nueva entrega registrada', 'body' => 'Alguien entregó.']],
            [$teacher, ['type' => 'forum_reply_received', 'author_name' => 'Autora']],
            [$other, ['format' => 'filament', 'title' => 'Aviso ajeno']],
        ] as [$owner, $data]) {
            $notification = new DatabaseNotification;
            $notification->forceFill([
                'id' => (string) Str::uuid(), 'type' => 'x', 'notifiable_type' => User::class,
                'notifiable_id' => $owner->id, 'data' => $data,
            ])->save();
        }

        Livewire::actingAs($teacher)->test(NotificationBell::class)
            ->call('toggle')
            ->assertSee('Nueva entrega registrada')
            ->assertSee('Autora')
            ->assertDontSee('Aviso ajeno')
            ->call('setFilter', 'forum')
            ->assertViewHas('notifications', fn ($n) => $n->count() === 1);
    }
}
