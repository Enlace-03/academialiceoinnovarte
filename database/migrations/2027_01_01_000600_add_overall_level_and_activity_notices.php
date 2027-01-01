<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->foreignId('overall_level_id')->nullable()->constrained('rubric_levels')->restrictOnDelete();
            $table->text('observation')->nullable();
        });

        Schema::create('sent_activity_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expected_evidence_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->date('due_date');
            $table->unsignedTinyInteger('threshold_days');
            $table->timestamp('sent_at');
            $table->timestamps();
            $table->unique(['expected_evidence_id', 'student_id', 'due_date', 'threshold_days'], 'sent_activity_unique');
        });

        Schema::create('sent_project_closing_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('closes_on');
            $table->unsignedTinyInteger('threshold_days');
            $table->timestamp('sent_at');
            $table->timestamps();
            $table->unique(['project_id', 'closes_on', 'threshold_days'], 'sent_closing_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sent_project_closing_notices');
        Schema::dropIfExists('sent_activity_reminders');
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('overall_level_id');
            $table->dropColumn('observation');
        });
    }
};
