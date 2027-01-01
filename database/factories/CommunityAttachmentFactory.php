<?php

namespace Database\Factories;

use App\Modules\Community\Models\CommunityAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommunityAttachmentFactory extends Factory
{
    protected $model = CommunityAttachment::class;

    public function definition(): array
    {
        return [
            'attachable_type' => 'forum_thread',
            'attachable_id' => 1,
            'type' => 'link',
            'url' => 'https://example.org/recurso',
        ];
    }
}
