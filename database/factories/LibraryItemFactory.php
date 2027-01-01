<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Support\LibrarySlots;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LibraryItem>
 */
class LibraryItemFactory extends Factory
{
    protected $model = LibraryItem::class;

    public function definition(): array
    {
        return [
            'type' => 'link',
            'section' => 'general',
            'title' => fake()->sentence(3),
            'url' => 'https://example.com/recurso',
            'for_teachers' => true,
            'for_students' => true,
            'for_families' => false,
            'created_by_user_id' => User::factory(),
            'author_kind' => 'docente',
            'status' => LibraryItem::PUBLISHED,
        ];
    }

    public function pdf(): static
    {
        return $this->state([
            'type' => 'documento', 'url' => null, 'file_disk' => 'local', 'file_path' => 'library/'.fake()->uuid().'.pdf',
            'original_filename' => 'documento.pdf', 'mime_type' => 'application/pdf', 'file_size' => 1000,
        ]);
    }

    public function official(string $slot): static
    {
        $section = LibrarySlots::sectionOf($slot);

        return $this->pdf()->state(['slot' => $slot, 'section' => $section, 'author_kind' => 'institucion'] + LibrarySlots::defaultAudience($section));
    }

    public function fromStudent(User $student, string $status = LibraryItem::IN_REVIEW): static
    {
        return $this->state(['created_by_user_id' => $student->id, 'author_kind' => 'estudiante', 'status' => $status]);
    }
}
