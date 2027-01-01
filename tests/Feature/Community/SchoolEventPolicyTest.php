<?php

namespace Tests\Feature\Community;

use App\Models\User;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Institution\Models\Institution;
use App\Modules\Institution\Models\SchoolGrade;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolEventPolicyTest extends TestCase
{
    use RefreshDatabase;

    private SchoolGrade $third;

    private SchoolGrade $sixth;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $institution = Institution::factory()->create();
        $this->third = SchoolGrade::factory()->create(['institution_id' => $institution->id, 'level' => 3, 'name' => '3°']);
        $this->sixth = SchoolGrade::factory()->create(['institution_id' => $institution->id, 'level' => 6, 'name' => '6°']);
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function event(array $attributes = []): SchoolEvent
    {
        return SchoolEvent::factory()->create($attributes + ['for_teachers' => false, 'for_families' => false, 'for_students' => false]);
    }

    private function assertSees(User $user, SchoolEvent $event, bool $expected): void
    {
        $this->assertSame($expected, $user->can('view', $event->fresh()));
        $this->assertSame($expected, SchoolEvent::visibleTo($user)->whereKey($event->id)->exists(), 'El scope no coincide con la Policy.');
    }

    public function test_each_role_only_sees_events_addressed_to_it(): void
    {
        $forStudents = $this->event(['for_students' => true]);
        $forFamilies = $this->event(['for_families' => true]);
        $student = $this->user('student', ['school_grade_id' => $this->third->id]);
        $parent = $this->user('parent');
        $parent->children()->attach($student->id, ['relationship' => 'madre']);

        $this->assertSees($student, $forStudents, true);
        $this->assertSees($student, $forFamilies, false);
        $this->assertSees($parent, $forFamilies, true);
        $this->assertSees($parent, $forStudents, false);
        $this->assertSees($this->user('secretary'), $forStudents, false);
        $this->assertSees($this->user('teacher'), $forStudents, true);
        $this->assertSees($this->user('rector'), $forFamilies, true);
    }

    public function test_grades_limit_students_and_families(): void
    {
        $event = $this->event(['for_students' => true, 'for_families' => true]);
        $event->grades()->attach($this->sixth->id);

        $inside = $this->user('student', ['school_grade_id' => $this->sixth->id]);
        $outside = $this->user('student', ['school_grade_id' => $this->third->id]);
        $noGrade = $this->user('student');
        $parentBoth = $this->user('parent');
        $parentBoth->children()->attach([$inside->id => ['relationship' => 'padre'], $outside->id => ['relationship' => 'padre']]);
        $parentOutside = $this->user('parent');
        $parentOutside->children()->attach($outside->id, ['relationship' => 'padre']);

        $this->assertSees($inside, $event, true);
        $this->assertSees($outside, $event, false);
        $this->assertSees($noGrade, $event, false);
        $this->assertSees($parentBoth, $event, true);
        $this->assertSees($parentOutside, $event, false);
    }

    public function test_teachers_edit_only_their_own_and_directors_any(): void
    {
        $teacher = $this->user('teacher');
        $own = $this->event(['created_by_user_id' => $teacher->id]);
        $other = $this->event();

        $this->assertTrue($teacher->can('create', SchoolEvent::class));
        $this->assertTrue($teacher->can('update', $own));
        $this->assertTrue($teacher->can('delete', $own));
        $this->assertFalse($teacher->can('update', $other));
        $this->assertFalse($teacher->can('delete', $other));

        foreach (['rector', 'coordinator'] as $role) {
            $this->assertTrue($this->user($role)->can('update', $other), $role);
        }

        foreach (['secretary', 'student', 'parent'] as $role) {
            $this->assertFalse($this->user($role)->can('create', SchoolEvent::class), $role);
            $this->assertFalse($this->user($role)->can('update', $other), $role);
        }
    }

    public function test_the_migration_gives_existing_roles_the_permissions(): void
    {
        $this->assertTrue($this->user('teacher')->checkPermissionTo('events.create'));
        $this->assertFalse($this->user('teacher')->checkPermissionTo('events.update.all'));
    }
}
