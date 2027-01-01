<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Datos de la rúbrica del portal. Las actuales quedan sin autor, tipo, ciclo ni periodo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rubrics', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->after('id');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->nullable();
            $table->foreignId('thinking_field_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cycle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('school_grade_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('semester')->nullable();
        });

        DB::table('rubrics')->whereNull('uuid')->orderBy('id')->pluck('id')
            ->each(fn ($id) => DB::table('rubrics')->where('id', $id)->update(['uuid' => (string) Str::uuid()]));

        Schema::table('rubrics', fn (Blueprint $table) => $table->unique('uuid'));
    }

    public function down(): void
    {
        Schema::table('rubrics', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            foreach (['created_by_user_id', 'thinking_field_id', 'cycle_id', 'school_grade_id'] as $column) {
                $table->dropConstrainedForeignId($column);
            }
            $table->dropColumn(['uuid', 'type', 'semester']);
        });
    }
};
