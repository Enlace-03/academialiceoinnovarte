<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calendario escolar. Las fechas y horas son la hora de reloj del colegio:
 * se guardan y se muestran tal cual, sin convertir de zona.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 150);
            $table->string('type', 20);
            $table->date('start_date');
            $table->date('end_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('place', 191)->nullable();
            $table->text('description')->nullable();
            $table->boolean('for_teachers')->default(false);
            $table->boolean('for_families')->default(false);
            $table->boolean('for_students')->default(false);
            $table->string('file_type', 10)->nullable();
            $table->string('file_disk', 30)->nullable();
            $table->string('file_path', 191)->nullable();
            $table->string('original_filename', 191)->nullable();
            $table->text('link_url')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['start_date', 'end_date']);
        });

        // Sin filas para un evento = todos los grados.
        Schema::create('school_event_grade', function (Blueprint $table) {
            $table->foreignId('school_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_grade_id')->constrained()->cascadeOnDelete();
            $table->unique(['school_event_id', 'school_grade_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_event_grade');
        Schema::dropIfExists('school_events');
    }
};
