<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('direct_conversations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            // El id menor va siempre en user_one_id: una sola conversación por pareja.
            $table->foreignId('user_one_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('user_two_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->unique(['user_one_id', 'user_two_id']);
            $table->index(['user_one_id', 'last_message_at']);
            $table->index(['user_two_id', 'last_message_at']);
        });

        Schema::create('direct_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('direct_conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('content')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('hidden_at')->nullable();
            $table->foreignId('hidden_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['direct_conversation_id', 'id']);
        });

        // Hasta dónde leyó cada persona, en las tres fuentes de mensajes.
        Schema::create('chat_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('readable_type', 40);
            $table->unsignedBigInteger('readable_id');
            $table->unsignedBigInteger('last_read_id')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'readable_type', 'readable_id']);
        });

        // Quién abrió qué conversación desde la supervisión. Solo se agregan filas.
        Schema::create('chat_supervision_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('readable_type', 40);
            $table->unsignedBigInteger('readable_id');
            $table->timestamp('viewed_at');

            $table->index(['readable_type', 'readable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_supervision_views');
        Schema::dropIfExists('chat_reads');
        Schema::dropIfExists('direct_messages');
        Schema::dropIfExists('direct_conversations');
    }
};
