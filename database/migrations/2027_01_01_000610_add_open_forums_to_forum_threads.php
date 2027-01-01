<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Foros sin proyecto y mesas interactivas. Solo agrega: ningún hilo existente cambia. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_threads', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->change();

            $table->string('kind', 20)->default('proyecto')->after('uuid');
            $table->string('category', 20)->nullable()->after('kind');
            $table->text('description')->nullable()->after('title');
            $table->foreignId('cycle_id')->nullable()->after('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_grade_id')->nullable()->after('cycle_id')->constrained('school_grades')->restrictOnDelete();
            $table->date('closes_on')->nullable();
            $table->timestamp('closed_at')->nullable();

            $table->index(['kind', 'closes_on']);
        });
    }

    public function down(): void
    {
        Schema::table('forum_threads', function (Blueprint $table) {
            $table->dropIndex(['kind', 'closes_on']);
            $table->dropConstrainedForeignId('cycle_id');
            $table->dropConstrainedForeignId('school_grade_id');
            $table->dropColumn(['kind', 'category', 'description', 'closes_on', 'closed_at']);
        });
    }
};
