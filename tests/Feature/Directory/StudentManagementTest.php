<?php

namespace Tests\Feature\Directory;

use App\Livewire\Directory\GroupDirectory;
use App\Livewire\Directory\StudentForm;
use App\Models\User;
use App\Modules\Communication\Notifications\AccessCredentials;
use App\Modules\Identity\Models\DataAuthorization;
use App\Modules\Identity\Models\DataTreatmentConsent;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Support\AcademicYear;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $rector;

    private SchoolGrade $third;

    private SchoolGrade $sixth;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
        Notification::fake();

        $this->rector = $this->user('rector');
        $middle = Cycle::factory()->create(['order' => 2]);
        $upper = Cycle::factory()->create(['order' => 3]);
        $this->third = SchoolGrade::factory()->create(['cycle_id' => $middle->id, 'level' => 3]);
        $this->sixth = SchoolGrade::factory()->create(['cycle_id' => $upper->id, 'level' => 6]);
        $this->group = Group::factory()->create(['cycle_id' => $middle->id, 'year' => AcademicYear::current()]);
        $this->actingAs($this->rector);
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function form(string $guardianEmail = 'Mama@Ejemplo.test'): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::test(StudentForm::class)->call('show')
            ->set('name', 'Juan Pérez')->set('document', '1.088.123.456')->set('gradeId', (string) $this->third->id)
            ->set('guardianName', 'Ana Gómez')->set('guardianEmail', $guardianEmail)->set('relationship', 'madre')
            ->set('authorizations.datos', true)->set('authorizations.imagen', true);
    }

    private function juan(): User
    {
        return User::where('name', 'Juan Pérez')->firstOrFail();
    }

    public function test_creating_a_student_creates_the_guardian_and_one_email_to_them(): void
    {
        $component = $this->form()->call('save')->assertHasNoErrors()->assertSee('Datos de acceso')->assertDontSee('Falta asignar el grupo');

        $student = $this->juan();
        $guardian = User::where('email', 'mama@ejemplo.test')->firstOrFail();

        $this->assertNull($student->email);
        $this->assertSame('1088123456', $student->username);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('1088123456', $student->password));
        $this->assertNull($student->temporary_password_expires_at);
        $this->assertSame($this->group->id, $student->group_id);
        $this->assertTrue($guardian->hasRole('parent'));
        $this->assertTrue($student->primaryGuardian()->is($guardian));
        $this->assertTrue(DataTreatmentConsent::where('student_id', $student->id)->where('parent_id', $guardian->id)->exists());
        $this->assertSame(['imagen'], array_keys(DataAuthorization::current($student, $guardian)));
        Notification::assertSentTo($guardian, AccessCredentials::class, fn (AccessCredentials $n) => count($n->accounts) === 2);
        Notification::assertNotSentTo($student, AccessCredentials::class);
        $component->assertSee($student->username);
    }

    public function test_from_sixth_grade_the_student_must_change_the_password(): void
    {
        $this->form()->set('gradeId', (string) $this->sixth->id)->call('save')
            ->assertSee('Al entrar deberá cambiarla')->assertDontSee('No tiene que cambiarla');

        $this->assertNotNull($this->juan()->temporary_password_expires_at);
    }

    public function test_the_document_is_required_and_cannot_repeat(): void
    {
        $this->form()->set('document', '')->call('save')->assertHasErrors('document');
        $this->form()->set('document', '12')->call('save')->assertHasErrors('document');

        $this->form()->call('save')->assertHasNoErrors();
        $this->form('otra@ejemplo.test')->set('document', '1088123456')->call('save')->assertHasErrors('document');
    }

    public function test_the_student_signs_in_with_the_document_written_with_dots(): void
    {
        $this->form()->call('save');
        auth()->logout();

        Livewire::test(\App\Livewire\Shared\Login::class)
            ->set('email', '1.088.123.456')->set('password', '1088123456')
            ->call('login')->assertSet('errorMessage', '');

        $this->assertAuthenticatedAs($this->juan());
    }

    public function test_an_existing_guardian_is_linked_without_changes(): void
    {
        $guardian = $this->user('parent', ['email' => 'mama@ejemplo.test', 'name' => 'Nombre Original']);
        $password = $guardian->password;

        $this->form()->call('save')->assertHasNoErrors()->assertSee('ya tenía cuenta: Nombre Original');

        $guardian->refresh();
        $this->assertSame(['Nombre Original', $password], [$guardian->name, $guardian->password]);
        Notification::assertSentTo($guardian, AccessCredentials::class, fn (AccessCredentials $n) => count($n->accounts) === 1);
    }

    public function test_wrong_emails_and_missing_consent_create_nothing(): void
    {
        $this->user('teacher', ['email' => 'profe@ejemplo.test']);
        $this->user('parent', ['email' => 'inactivo@ejemplo.test', 'is_active' => false]);
        $before = User::count();

        $this->form('profe@ejemplo.test')->call('save')->assertHasErrors('guardianEmail');
        $this->form('inactivo@ejemplo.test')->call('save')->assertHasErrors('guardianEmail')->assertSee('desactivada');
        $this->form()->set('email', 'mama@ejemplo.test')->call('save')->assertHasErrors('email');
        $this->form()->set('authorizations.datos', false)->call('save')->assertHasErrors('authorizations');

        $this->assertSame($before, User::count());
    }

    public function test_only_the_rector_manages_students(): void
    {
        $this->form()->call('save');
        $student = $this->juan();

        foreach (['teacher', 'coordinator'] as $role) {
            $this->actingAs($this->user($role));
            Livewire::test(StudentForm::class)->call('show')->assertForbidden();
            Livewire::test(StudentForm::class)->call('show', $student->uuid)->assertForbidden();
            Livewire::test(GroupDirectory::class)->call('askDelete', $student->uuid)->assertForbidden();
            Livewire::test(GroupDirectory::class)->assertDontSee('Agregar estudiante')->assertDontSee('Eliminar');
        }
    }

    public function test_editing_changes_grade_guardian_and_authorizations_without_touching_passwords(): void
    {
        $this->form()->call('save');
        $student = $this->juan();
        $guardian = $student->primaryGuardian();
        $hashes = [$student->password, $guardian->password];
        Notification::fake();

        Livewire::test(StudentForm::class)->call('show', $student->uuid)
            ->assertSet('hasConsent', true)->assertSet('authorizations.imagen', true)
            ->set('gradeId', (string) $this->sixth->id)->assertSee('Cambia de ciclo')
            ->set('guardianName', 'Ana María Gómez')->set('relationship', 'tutor')
            ->set('authorizations.imagen', false)->set('authorizations.publicacion', true)
            ->call('save')->assertHasNoErrors()->assertSet('open', false);

        $student->refresh();
        $guardian->refresh();
        $this->assertSame([$this->sixth->id, null], [$student->school_grade_id, $student->group_id]);
        $this->assertSame(['Ana María Gómez', 'tutor'], [$guardian->name, $student->primaryGuardian()->pivot->relationship]);
        $current = DataAuthorization::current($student, $guardian);
        $this->assertFalse($current['imagen']->granted);
        $this->assertTrue($current['publicacion']->granted);
        $this->assertSame($hashes, [$student->password, $guardian->password]);
        Notification::assertNothingSent();
    }

    public function test_a_photo_needs_the_image_authorization(): void
    {
        Storage::fake('local');

        $this->form()->set('authorizations.imagen', false)->set('photo', UploadedFile::fake()->image('a.jpg', 400, 400))
            ->call('save')->assertHasNoErrors()->assertSee('falta autorizar el uso de imagen');
        $this->assertNull($this->juan()->photo_path);

        Livewire::test(StudentForm::class)->call('show', $this->juan()->uuid)
            ->set('authorizations.imagen', true)->set('photo', UploadedFile::fake()->image('a.jpg', 400, 400))
            ->call('save')->assertHasNoErrors();
        $this->assertNotNull($this->juan()->photo_path);
    }

    public function test_deleting_deactivates_the_student_but_not_the_guardian(): void
    {
        $this->form()->call('save');
        $student = $this->juan();

        Livewire::test(GroupDirectory::class)->call('showGrade', 3)->call('askDelete', $student->uuid)->assertSee('Eliminar estudiante')->call('delete');

        $this->assertFalse($student->fresh()->is_active);
        $this->assertTrue($student->primaryGuardian()->is_active);
    }
}
