<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_posts', function (Blueprint $table) {
            // Lo ya publicado era para los docentes.
            $table->string('audience', 20)->default('teachers')->after('type');
        });

        Schema::create('staff_post_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('school_grade_id')->nullable()->constrained('school_grades')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_post_targets');

        Schema::table('staff_posts', fn (Blueprint $table) => $table->dropColumn('audience'));
    }
};
