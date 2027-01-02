<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            // Un mensaje de ciclo lleva solo group_id; uno de grado, solo school_grade_id.
            $table->unsignedBigInteger('group_id')->nullable()->change();
            $table->foreignId('school_grade_id')->nullable()->after('group_id')->constrained('school_grades')->restrictOnDelete();
            $table->index(['school_grade_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropForeign(['school_grade_id']);
            $table->dropIndex(['school_grade_id', 'id']);
            $table->dropColumn('school_grade_id');
        });
    }
};
