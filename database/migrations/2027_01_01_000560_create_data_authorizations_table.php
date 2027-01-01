<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Solo se agregan filas: la vigente es la más reciente por persona, quien autoriza y tipo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_authorizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('granted_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20);
            $table->boolean('granted');
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('policy_version', 20);
            $table->timestamps();
            $table->index(['subject_user_id', 'type', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_authorizations');
    }
};
