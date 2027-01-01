<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** accepted_formats null = todo. Un recurso cuelga de una fase o del proyecto, nunca de los dos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expected_evidences', function (Blueprint $table) {
            $table->json('accepted_formats')->nullable();
            $table->date('due_date')->nullable()->index();
        });

        Schema::table('resources', function (Blueprint $table) {
            $table->unsignedBigInteger('phase_id')->nullable()->change();
            $table->string('url_or_path', 2000)->nullable()->change();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('file_disk', 20)->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 127)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('expected_evidences', function (Blueprint $table) {
            $table->dropIndex(['due_date']);
            $table->dropColumn(['accepted_formats', 'due_date']);
        });

        Schema::table('resources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('project_id');
            $table->dropColumn(['file_disk', 'file_path', 'original_filename', 'mime_type']);
        });
    }
};
