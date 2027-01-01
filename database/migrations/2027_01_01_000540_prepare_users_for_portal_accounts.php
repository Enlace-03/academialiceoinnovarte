<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cuentas del portal: un estudiante puede no tener correo y entra con usuario. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // El índice único existente se conserva y admite varios vacíos.
            $table->string('email')->nullable()->change();
            $table->string('username', 40)->nullable()->unique()->after('email');
            $table->timestamp('temporary_password_expires_at')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        // email se deja nullable: volverlo obligatorio fallaría con las cuentas sin correo.
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'temporary_password_expires_at']);
        });
    }
};
