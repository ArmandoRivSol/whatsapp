<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1) Nombre de grupo
        Schema::table('conversations', function (Blueprint $table) {
            if (!Schema::hasColumn('conversations', 'name')) {
                $table->string('name', 80)->nullable()->after('type');
            }
        });

        // 2) Permitir type = group (en MySQL es enum en este proyecto)
        // En SQLite no se altera enum; en ese caso simplemente se guardará "group" como texto si la columna es string.
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            // Amplía enum(type) para permitir 'group'
            DB::statement("ALTER TABLE conversations MODIFY COLUMN type ENUM('direct','group') NOT NULL DEFAULT 'direct'");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE conversations MODIFY COLUMN type ENUM('direct') NOT NULL DEFAULT 'direct'");
        }

        Schema::table('conversations', function (Blueprint $table) {
            if (Schema::hasColumn('conversations', 'name')) {
                $table->dropColumn('name');
            }
        });
    }
};
