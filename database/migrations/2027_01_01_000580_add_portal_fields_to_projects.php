<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Los proyectos actuales quedan como ABP con las cuatro fases y para todo el ciclo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('type', 20)->default('abp');
            $table->string('structure', 20)->default('fases');
            // restrict: si se vaciara, un proyecto de un grado pasaría a verlo todo el ciclo.
            $table->foreignId('school_grade_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('closes_on')->nullable();
            $table->foreignId('rubric_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('guide_item_id')->nullable()->constrained('library_items')->nullOnDelete();
            $table->string('cover_disk', 20)->nullable();
            $table->string('cover_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            foreach (['school_grade_id', 'rubric_id', 'guide_item_id'] as $column) {
                $table->dropConstrainedForeignId($column);
            }
            $table->dropColumn(['type', 'structure', 'starts_on', 'closes_on', 'cover_disk', 'cover_path']);
        });
    }
};
