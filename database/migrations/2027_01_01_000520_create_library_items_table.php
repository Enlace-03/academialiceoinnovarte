<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Biblioteca digital y documentos oficiales. `slot` es el espacio fijo de un PDF
 * oficial; al eliminar se libera y la fila se conserva (el archivo no).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 12);
            $table->string('section', 20);
            $table->string('slot', 80)->nullable()->unique();
            $table->string('topic', 40)->nullable();
            $table->foreignId('cycle_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('school_year')->nullable();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('performer', 150)->nullable();
            $table->text('lyrics')->nullable();
            $table->text('url')->nullable();
            $table->string('file_disk', 30)->nullable();
            $table->string('file_path', 191)->nullable();
            $table->string('original_filename', 191)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->boolean('for_teachers')->default(false);
            $table->boolean('for_students')->default(false);
            $table->boolean('for_families')->default(false);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_kind', 12);
            $table->string('status', 12)->default('publicado');
            $table->string('review_note', 300)->nullable();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'status']);
            $table->index('section');
            $table->index(['created_by_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_items');
    }
};
