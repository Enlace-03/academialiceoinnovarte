<?php

namespace Tests\Feature\Directory;

use App\Livewire\Directory\TeacherDirectory;
use App\Livewire\Directory\TeacherForm;
use App\Livewire\Shared\MyProfile;
use App\Models\User;
use App\Modules\Communication\Notifications\AccessCredentials;
use App\Modules\Identity\Models\DataAuthorization;
use App\Modules\Identity\Models\TeacherGradeAssignment;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RoleLevelSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TeacherManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $rector;

    private SchoolGrade $third;

    private SchoolGrade $fourth;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(RoleLevelSeeder::class);
        Notification::fake();

        $this->rector = $this->user('rector');
        $cycle = Cycle::factory()->create(['order' => 2]);
        $this->third = SchoolGrade::factory()->create(['cycle_id' => $cycle->id, 'level' => 3]);
        $this->fourth = SchoolGrade::factory()->create(['cycle_id' => $cycle->id, 'level' => 4]);
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function form(): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::test(TeacherForm::class)->call('show')
            ->set('name', 'Nueva Docente')->set('email', '  Nueva@Ejemplo.test ')
            ->set('gradeIds', [(string) $this->third->id])->set('directorGradeId', (string) $this->fourth->id);
    }

    public function test_the_rector_creates_a_teacher_who_gets_the_access_data_once(): void
    {
        $this->actingAs($this->rector);

        $component = $this->form()->call('save')->assertHasNoErrors()->assertSee('Datos de acceso');

        $teacher = User::where('email', 'nueva@ejemplo.test')->firstOrFail();
        $this->assertTrue($teacher->hasRole('teacher'));
        $this->assertTrue($teacher->hasTemporaryPassword());
        // El grado que dirige se suma a los grados a cargo.
        $this->assertEqualsCanonicalizing([$this->third->id, $this->fourth->id], TeacherGradeAssignment::where('user_id', $teacher->id)->pluck('school_grade_id')->all());
        $this->assertTrue(TeacherGradeAssignment::directorOf($this->fourth->id)->is($teacher));
        Notification::assertSentTo($teacher, AccessCredentials::class);

        preg_match('/Contraseña: <strong[^>]*>([^<]+)</', $component->html(), $match);
        $this->assertTrue(Hash::check(html_entity_decode($match[1]), $teacher->password));
        $component->call('close')->assertDontSee($match[1]);
    }

    public function test_only_the_rector_manages_teachers(): void
    {
        $other = $this->user('teacher');

        foreach (['teacher', 'coordinator'] as $role) {
            $this->actingAs($this->user($role));
            Livewire::test(TeacherForm::class)->call('show')->assertForbidden();
            Livewire::test(TeacherForm::class)->call('show', $other->uuid)->assertForbidden();
            Livewire::test(TeacherDirectory::class)->call('askDelete', $other->uuid)->assertForbidden();
            Livewire::test(TeacherDirectory::class)->assertDontSee('Agregar docente');
        }

        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_a_grade_has_one_director_and_emails_are_unique(): void
    {
        $director = $this->user('teacher', ['name' => 'Ana Gómez', 'email' => 'nueva@ejemplo.test']);
        TeacherGradeAssignment::factory()->create(['user_id' => $director->id, 'school_grade_id' => $this->fourth->id, 'is_director' => true]);
        $this->actingAs($this->rector);

        $this->form()->call('save')->assertHasErrors('email');
        $this->form()->set('email', 'otra@ejemplo.test')->call('save')->assertHasErrors('directorGradeId')->assertSee('Ana Gómez');
        $this->assertSame(0, User::where('email', 'otra@ejemplo.test')->count());

        $director->update(['is_active' => false]);
        $this->form()->set('email', 'otra@ejemplo.test')->call('save')->assertHasNoErrors();
        $this->assertSame('otra@ejemplo.test', TeacherGradeAssignment::directorOf($this->fourth->id)->email);
    }

    public function test_editing_syncs_grades_and_keeps_the_email(): void
    {
        $teacher = $this->user('teacher', ['email' => 'fija@ejemplo.test']);
        TeacherGradeAssignment::factory()->create(['user_id' => $teacher->id, 'school_grade_id' => $this->third->id]);
        $this->actingAs($this->rector);

        Livewire::test(TeacherForm::class)->call('show', $teacher->uuid)->assertSet('gradeIds', [(string) $this->third->id])
            ->set('name', 'Otro Nombre')->set('email', 'cambiada@ejemplo.test')->set('gradeIds', [(string) $this->fourth->id])
            ->call('save')->assertHasNoErrors()->assertSet('open', false);

        $this->assertSame(['fija@ejemplo.test', 'Otro Nombre'], [$teacher->fresh()->email, $teacher->fresh()->name]);
        $this->assertSame([$this->fourth->id], TeacherGradeAssignment::where('user_id', $teacher->id)->pluck('school_grade_id')->all());
    }

    public function test_deleting_only_deactivates(): void
    {
        $teacher = $this->user('teacher', ['name' => 'Se Va']);
        $this->actingAs($this->rector);

        Livewire::test(TeacherDirectory::class)->call('askDelete', $teacher->uuid)->assertSee('Eliminar docente')->call('delete')->assertDontSee('Se Va');

        $this->assertFalse($teacher->fresh()->is_active);
    }

    public function test_a_photo_is_saved_for_the_new_teacher(): void
    {
        Storage::fake('local');
        $this->actingAs($this->rector);

        $this->form()->set('photo', UploadedFile::fake()->image('foto.jpg', 600, 600))->call('save')->assertHasNoErrors();

        $this->assertNotNull(User::where('email', 'nueva@ejemplo.test')->value('photo_path'));
    }

    public function test_teachers_answer_their_own_authorizations_and_edit_their_profile(): void
    {
        $teacher = $this->user('teacher');
        $this->actingAs($teacher)->get(route('portal.home'))->assertSee('Tienes autorizaciones por responder');

        Livewire::test(MyProfile::class)
            ->set('title', 'Magíster')->set('bio', 'Enseño música')->call('saveTeacherProfile')->assertHasNoErrors()
            ->set('authorizations', ['imagen' => 'si', 'informacion' => 'no', 'datos' => 'si', 'publicacion' => 'no'])
            ->call('saveAuthorizations')->assertHasNoErrors()->assertSee('Última respuesta');

        $this->assertSame('Magíster', $teacher->teacherProfile()->value('title'));
        $this->assertSame(4, DataAuthorization::where('subject_user_id', $teacher->id)->count());
        $this->get(route('portal.home'))->assertDontSee('Tienes autorizaciones por responder');

        // La de datos no se retira desde la app.
        Livewire::test(MyProfile::class)->set('authorizations.datos', 'no')->call('saveAuthorizations')->assertHasErrors('authorizations');
    }

    public function test_the_rector_cannot_answer_for_a_teacher(): void
    {
        $teacher = $this->user('teacher');
        $this->actingAs($this->rector);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(\App\Modules\Identity\Actions\RecordAuthorizationsAction::class)->execute($teacher, $teacher, ['imagen' => true], $this->rector);
    }
}
