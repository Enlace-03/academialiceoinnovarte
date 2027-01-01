<?php

namespace Tests\Feature\Library;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibrarySlots;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryItemPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['super_admin', 'rector', 'coordinator', 'teacher', 'student', 'parent', 'secretary'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function user(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    private function item(array $attributes = []): LibraryItem
    {
        return LibraryItem::factory()->create($attributes + ['for_teachers' => false, 'for_students' => false, 'for_families' => false]);
    }

    private function assertSees(User $user, LibraryItem $item, bool $expected): void
    {
        $this->assertSame($expected, $user->can('view', $item->fresh()), 'Policy: '.$user->getRoleNames()->first()." / {$item->title}");
        $this->assertSame($expected, LibraryItem::visibleTo($user)->whereKey($item->id)->exists(), 'Scope: '.$user->getRoleNames()->first()." / {$item->title}");
    }

    public function test_scope_and_policy_agree_for_every_role_status_and_audience(): void
    {
        $student = $this->user('student');
        $items = [];
        foreach (['publicado', 'en_revision', 'no_aprobado'] as $status) {
            foreach (['for_teachers', 'for_students', 'for_families'] as $audience) {
                $items[] = $this->item(['status' => $status, $audience => true]);
                $items[] = $this->item(['status' => $status, $audience => true, 'author_kind' => 'estudiante', 'created_by_user_id' => $student->id]);
                $items[] = $this->item(['status' => $status, $audience => true, 'section' => 'meta']);
            }
        }

        foreach ([...self::ROLES, null] as $role) {
            $user = $role === null ? $student : $this->user($role);
            foreach ($items as $item) {
                $this->assertSame($user->can('view', $item), LibraryItem::visibleTo($user)->whereKey($item->id)->exists(),
                    ($role ?? 'autor')." {$item->status} {$item->section} {$item->author_kind}");
            }
        }
    }

    public function test_who_sees_what(): void
    {
        $forStudents = $this->item(['for_students' => true]);
        $forFamilies = $this->item(['for_families' => true]);
        $this->assertSees($this->user('student'), $forStudents, true);
        $this->assertSees($this->user('student'), $forFamilies, false);
        $this->assertSees($this->user('parent'), $forFamilies, true);
        $this->assertSees($this->user('parent'), $forStudents, false);
        $this->assertSees($this->user('teacher'), $forStudents, false);
        $this->assertSees($this->user('rector'), $forStudents, true);
        $this->assertSees($this->user('secretary'), $forStudents, false);
    }

    public function test_pending_student_upload_is_only_for_its_author_and_staff(): void
    {
        $author = $this->user('student');
        $item = $this->item(['author_kind' => 'estudiante', 'created_by_user_id' => $author->id, 'status' => 'en_revision', 'for_students' => true, 'for_families' => true]);

        $this->assertSees($author, $item, true);
        $this->assertSees($this->user('teacher'), $item, true);
        $this->assertSees($this->user('student'), $item, false);
        $this->assertSees($this->user('parent'), $item, false);
    }

    public function test_a_goal_is_never_visible_to_students_or_families(): void
    {
        $goal = $this->item(['section' => 'meta', 'for_teachers' => true, 'for_students' => true, 'for_families' => true]);

        $this->assertSees($this->user('student'), $goal, false);
        $this->assertSees($this->user('parent'), $goal, false);
        $this->assertSees($this->user('teacher'), $goal, true);
    }

    public function test_edit_delete_and_review(): void
    {
        [$teacher, $other, $rector, $student] = [$this->user('teacher'), $this->user('teacher'), $this->user('rector'), $this->user('student')];
        $mine = $this->item(['created_by_user_id' => $teacher->id]);
        $official = LibraryItem::factory()->official('pei')->create(['created_by_user_id' => $teacher->id]);
        $studentItem = $this->item(['author_kind' => 'estudiante', 'created_by_user_id' => $student->id, 'status' => 'en_revision']);

        $this->assertTrue($teacher->can('update', $mine));
        $this->assertTrue($teacher->can('delete', $mine));
        $this->assertFalse($other->can('update', $mine));
        $this->assertFalse($other->can('delete', $mine));
        $this->assertTrue($rector->can('delete', $mine));
        $this->assertFalse($rector->can('update', $mine), 'Un directivo no edita lo ajeno.');

        $this->assertFalse($teacher->can('update', $official), 'Un documento oficial no es de su autor.');
        $this->assertFalse($teacher->can('delete', $official));
        $this->assertTrue($rector->can('update', $official));
        $this->assertTrue($rector->can('delete', $official));

        $this->assertTrue($student->can('create', LibraryItem::class));
        $this->assertTrue($student->can('update', $studentItem));
        $this->assertTrue($student->can('delete', $studentItem));
        $this->assertFalse($this->user('parent')->can('create', LibraryItem::class));
        $this->assertFalse($this->user('secretary')->can('viewAny', LibraryItem::class));
        $this->assertTrue($this->user('parent')->can('viewAny', LibraryItem::class));

        $this->assertTrue($teacher->can('review', $studentItem));
        $this->assertFalse($student->can('review', $studentItem));
        $this->assertFalse($teacher->can('review', $mine));
        $this->assertFalse($teacher->can('manageOfficial', LibraryItem::class));
        $this->assertTrue($rector->can('manageOfficial', LibraryItem::class));
    }

    public function test_author_label_hides_student_names_from_other_families(): void
    {
        $student = User::factory()->create(['name' => 'Ana Secreta'])->assignRole('student');
        $item = $this->item(['author_kind' => 'estudiante', 'created_by_user_id' => $student->id]);
        $parent = $this->user('parent');

        $this->assertSame('un estudiante', $item->authorLabel($parent));
        $this->assertSame('tú', $item->authorLabel($student));
        $this->assertSame('Ana Secreta', $item->authorLabel($this->user('teacher')));

        $parent->children()->attach($student->id, ['relationship' => 'madre', 'is_primary_contact' => true]);
        $this->assertSame('Ana Secreta', $item->fresh()->authorLabel($parent));
    }

    public function test_slot_keys(): void
    {
        $this->assertSame('institucional', LibrarySlots::sectionOf('sie'));
        $this->assertSame('abp', LibrarySlots::sectionOf(LibrarySlots::abp(2, 3)));
        $this->assertSame('catedra', LibrarySlots::sectionOf(LibrarySlots::catedra(4)));
        $this->assertSame('meta', LibrarySlots::sectionOf(LibrarySlots::meta('ambiente', null, 2027)));
        $this->assertNull(LibrarySlots::sectionOf('abp:5:1'));
        $this->assertNull(LibrarySlots::sectionOf('abp:1:4'));
        $this->assertNull(LibrarySlots::sectionOf('otro'));
    }
}
