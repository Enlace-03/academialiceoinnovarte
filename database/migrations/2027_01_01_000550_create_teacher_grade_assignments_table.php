<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_profiles', function (Blueprint $table) {
            $table->string('title', 150)->nullable();
            $table->text('bio')->nullable();
            $table->foreignId('thinking_field_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('teacher_grade_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_grade_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->boolean('is_director')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'school_grade_id', 'year'], 'teacher_grade_year_unique');
            $table->index(['school_grade_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_grade_assignments');
        Schema::table('teacher_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('thinking_field_id');
            $table->dropColumn(['title', 'bio']);
        });
    }
};
