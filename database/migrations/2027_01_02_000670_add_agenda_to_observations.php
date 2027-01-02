<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('observations', function (Blueprint $table) {
            $table->string('type', 20)->nullable()->after('project_id');
            $table->text('recommendations')->nullable()->after('content');
            // El grado al enviar: la nota no cambia cuando el estudiante pasa de año.
            $table->foreignId('school_grade_id')->nullable()->after('type')->constrained()->nullOnDelete();
            $table->timestamp('shared_at')->nullable();
            $table->timestamp('confirm_reminded_at')->nullable();

            $table->index(['student_id', 'shared_at']);
            $table->index(['teacher_id', 'shared_at']);
        });

        Schema::create('observation_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('observation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('read_at');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['observation_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observation_reads');

        Schema::table('observations', function (Blueprint $table) {
            $table->dropIndex(['student_id', 'shared_at']);
            $table->dropIndex(['teacher_id', 'shared_at']);
            $table->dropConstrainedForeignId('school_grade_id');
            $table->dropColumn(['type', 'recommendations', 'shared_at', 'confirm_reminded_at']);
        });
    }
};
