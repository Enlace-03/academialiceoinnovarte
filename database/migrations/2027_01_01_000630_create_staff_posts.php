<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_posts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 20);
            $table->string('title', 150);
            $table->text('message');
            $table->date('meeting_date')->nullable();
            $table->time('meeting_time')->nullable();
            $table->string('place', 191)->nullable();
            $table->string('meeting_url', 2000)->nullable();
            $table->date('closes_on');
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('school_event_id')->nullable()->constrained('school_events')->nullOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'closes_on']);
        });

        Schema::create('staff_post_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_reply_id')->nullable()->constrained('staff_post_replies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('content')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('hidden_at')->nullable();
            $table->foreignId('hidden_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('staff_post_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->string('attendance', 10)->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->unique(['staff_post_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_post_receipts');
        Schema::dropIfExists('staff_post_replies');
        Schema::dropIfExists('staff_posts');
    }
};
