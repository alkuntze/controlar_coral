<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A liderança de naipe passa a ser do coralista (naipes.lider_coralista_id), não do usuário.
 * O chefe de naipe enxerga o naipe que o coralista dele lidera; users.naipe_id deixa de existir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('naipes', function (Blueprint $table) {
            $table->foreignId('lider_coralista_id')->nullable()->unique()->after('ordem')
                ->constrained('coralistas')->nullOnDelete();
        });

        // Chefes de naipe já ligados a um coralista do mesmo naipe viram líderes.
        $chefes = DB::table('users')
            ->join('coralistas', 'coralistas.id', '=', 'users.coralista_id')
            ->where('users.perfil', 'chefe_naipe')
            ->whereColumn('coralistas.naipe_id', 'users.naipe_id')
            ->orderBy('users.id')
            ->get(['users.naipe_id', 'users.coralista_id']);

        foreach ($chefes->unique('naipe_id') as $chefe) {
            DB::table('naipes')->where('id', $chefe->naipe_id)->update(['lider_coralista_id' => $chefe->coralista_id]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('naipe_id');
        });

        $this->recriarIndiceDoMaster();
    }

    /** O SQLite recria a tabela ao remover coluna e perde o WHERE do índice parcial. */
    private function recriarIndiceDoMaster(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_master_unico');
        DB::statement('CREATE UNIQUE INDEX users_master_unico ON users (master) WHERE master = true');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('naipe_id')->nullable()->after('perfil')->constrained('naipes')->nullOnDelete();
        });

        $this->recriarIndiceDoMaster();

        foreach (DB::table('naipes')->whereNotNull('lider_coralista_id')->get() as $naipe) {
            DB::table('users')->where('coralista_id', $naipe->lider_coralista_id)->update(['naipe_id' => $naipe->id]);
        }

        Schema::table('naipes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lider_coralista_id');
        });
    }
};
