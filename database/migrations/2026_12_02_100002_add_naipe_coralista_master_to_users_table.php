<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('naipe_id')->nullable()->after('perfil')->constrained('naipes')->nullOnDelete();
            $table->foreignId('coralista_id')->nullable()->unique()->after('naipe_id')->constrained('coralistas')->nullOnDelete();
            $table->boolean('master')->default(false)->after('ativo');
        });

        // Só pode existir um administrador master.
        DB::statement('CREATE UNIQUE INDEX users_master_unico ON users (master) WHERE master = true');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_master_unico');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coralista_id');
            $table->dropConstrainedForeignId('naipe_id');
            $table->dropColumn('master');
        });
    }
};
