<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un borrador de entrega (status=draft) todavía no tiene fecha de entrega.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->change();
        });
    }

    /** No borra borradores: les pone la fecha de su última modificación antes de volver a NOT NULL. */
    public function down(): void
    {
        DB::table('submissions')->whereNull('submitted_at')->update(['submitted_at' => DB::raw('updated_at')]);

        Schema::table('submissions', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable(false)->change();
        });
    }
};
