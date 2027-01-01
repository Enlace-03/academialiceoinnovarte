<?php

namespace Tests\Feature\Identity;

use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Livewire\Directory\AccessReset;
use App\Livewire\Shared\Login;
use App\Livewire\Shared\MyProfile;
use App\Models\User;
use App\Modules\Communication\Notifications\AccessCredentials;
use App\Modules\Identity\Actions\GenerateUsernameAction;
use App\Modules\Identity\Actions\IssueTemporaryPasswordAction;
use App\Modules\Identity\Actions\ResetAccessAction;
use App\Modules\Identity\Actions\SendAccessCredentialsAction;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class TemporaryPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $rector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
        $this->rector = $this->user('rector');
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    /** @return array{0: User, 1: User} */
    private function family(array $student = []): array
    {
        $child = $this->user('student', ['name' => 'Ánna María Pérez', 'email' => null] + $student);
        $parent = $this->user('parent');
        $parent->children()->attach($child->id, ['relationship' => 'madre', 'is_primary_contact' => true]);

        return [$child, $parent];
    }

    public function test_a_username_has_the_first_name_only_and_never_repeats(): void
    {
        $username = app(GenerateUsernameAction::class)->execute('Ánna María Pérez');

        $this->assertMatchesRegularExpression('/^anna\.\d{4}$/', $username);
        $this->assertNotSame($username, app(GenerateUsernameAction::class)->execute('Ánna'));
    }

    public function test_issuing_marks_it_temporary_and_closes_other_sessions(): void
    {
        [$child] = $this->family();
        DB::table('sessions')->insert(['id' => 'vieja', 'user_id' => $child->id, 'payload' => '', 'last_activity' => time()]);

        $password = app(IssueTemporaryPasswordAction::class)->execute($this->rector, $child);
        $child->refresh();

        $this->assertTrue(Hash::check($password, $child->password));
        $this->assertNotNull($child->username);
        $this->assertTrue($child->hasTemporaryPassword());
        $this->assertFalse($child->temporaryPasswordExpired());
        $this->assertSame(0, DB::table('sessions')->where('id', 'vieja')->count());
    }

    public function test_only_who_may_reset_can_issue(): void
    {
        [$child] = $this->family();

        $this->expectException(AuthorizationException::class);
        app(IssueTemporaryPasswordAction::class)->execute($this->user('teacher'), $child);
    }

    public function test_the_student_password_goes_to_the_guardian_and_never_to_the_student(): void
    {
        Notification::fake();
        config()->set('queue.default', 'database');
        [$child, $parent] = $this->family(['email' => null]);
        $child->forceFill(['email' => 'estudiante@ejemplo.test'])->save();

        $entry = app(ResetAccessAction::class)->execute($this->rector, $child);

        Notification::assertSentTo($parent, AccessCredentials::class);
        Notification::assertNotSentTo($child, AccessCredentials::class);
        $this->assertStringContainsString('***@', $entry['sentTo']);
        $this->assertSame($child->fresh()->username, $entry['login']);
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_without_a_working_mailer_the_password_is_not_sent_or_logged(): void
    {
        config()->set('mail.default', 'log');
        Notification::fake();
        [, $parent] = $this->family();

        $this->assertFalse(app(SendAccessCredentialsAction::class)->execute($parent, []));
        Notification::assertNothingSent();

        config()->set('mail.default', 'smtp');
        config()->set('mail.mailers.smtp.transport', 'esto-no-existe');
        Notification::swap(new \Illuminate\Notifications\ChannelManager($this->app));
        $this->assertFalse(app(SendAccessCredentialsAction::class)->execute($parent, [['name' => 'A', 'login' => 'a', 'password' => 'b']]));
    }

    public function test_login_works_with_username_or_email_ignoring_case_and_spaces(): void
    {
        $child = $this->user('student', ['username' => 'anna.1234', 'email' => 'anna@ejemplo.test']);

        Livewire::test(Login::class)->set('email', '  ANNA.1234 ')->set('password', 'password')->call('login')->assertRedirect();
        $this->assertAuthenticatedAs($child);
        auth()->logout();

        Livewire::test(Login::class)->set('email', 'Anna@Ejemplo.test')->set('password', 'password')->call('login')->assertRedirect();
        $this->assertAuthenticatedAs($child);
    }

    public function test_an_expired_temporary_password_does_not_enter(): void
    {
        $teacher = $this->user('teacher');
        $teacher->forceFill(['temporary_password_expires_at' => now()->subDay()])->save();

        Livewire::test(Login::class)->set('email', $teacher->email)->set('password', 'password')->call('login')
            ->assertSee('venció')->assertNoRedirect();
        $this->assertGuest();
        $this->assertFalse($teacher->canAccessPanel(Filament::getPanel('academic')));
    }

    public function test_a_temporary_password_forces_the_change_everywhere_except_in_a_delivered_session(): void
    {
        $teacher = $this->user('teacher');
        $teacher->forceFill(['temporary_password_expires_at' => now()->addDay()])->save();
        $change = route('profile.show', ['ventana' => 'clave']);

        $this->actingAs($teacher)->get(route('portal.home'))->assertRedirect($change);
        $this->get(route('portal.teachers'))->assertRedirect($change);
        $this->get('/academia')->assertRedirect($change);
        $this->get(route('profile.show'))->assertOk()->assertSee('Cambia tu contraseña temporal');
        $this->withSession(['active_grant_id' => 999999])->get(route('portal.home'))->assertDontSee('contraseña temporal');
    }

    public function test_changing_it_requires_a_different_one_and_ends_the_obligation(): void
    {
        $teacher = $this->user('teacher');
        $teacher->forceFill(['temporary_password_expires_at' => now()->addDay()])->save();
        $this->actingAs($teacher);

        Livewire::test(MyProfile::class)->call('close')->assertSet('dialog', 'clave')
            ->set('currentPassword', 'password')->set('newPassword', 'password')->set('newPassword_confirmation', 'password')
            ->call('changePassword')->assertHasErrors('newPassword');

        Livewire::test(MyProfile::class)
            ->set('currentPassword', 'password')->set('newPassword', 'otraClave123')->set('newPassword_confirmation', 'otraClave123')
            ->call('changePassword')->assertHasNoErrors()->assertSet('dialog', '');

        $this->assertFalse($teacher->fresh()->hasTemporaryPassword());
    }

    public function test_the_reset_window_shows_the_password_once_and_keeps_it_out_of_the_state(): void
    {
        Notification::fake();
        [$child] = $this->family();
        $this->actingAs($this->rector);

        $component = Livewire::test(AccessReset::class, ['subject' => $child->uuid])->call('show')->set('who', 'propia')->call('confirm');
        $component->assertSee('Datos de acceso');
        preg_match('/Contraseña: <strong[^>]*>([^<]+)</', $component->html(), $match);
        $password = html_entity_decode($match[1]);

        $this->assertTrue(Hash::check($password, $child->fresh()->password));
        $this->assertStringNotContainsString($password, json_encode($component->snapshot));
        $component->call('$refresh')->assertDontSee($password);
    }

    public function test_a_teacher_cannot_reset_from_the_window(): void
    {
        [$child] = $this->family();
        $this->actingAs($this->user('teacher'));

        Livewire::test(AccessReset::class, ['subject' => $child->uuid])->call('show')->assertForbidden();
    }

    public function test_the_admin_panel_can_reset_a_password(): void
    {
        Notification::fake();
        [, $parent] = $this->family();
        $secretary = $this->user('secretary');
        $this->actingAs($secretary);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(EditUser::class, ['record' => $parent->getRouteKey()])
            ->callAction('resetAccess')
            ->assertSee('Datos de acceso');

        $this->assertTrue($parent->fresh()->hasTemporaryPassword());
        Notification::assertSentTo($parent, AccessCredentials::class);
    }
}
