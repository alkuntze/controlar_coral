<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chamada depois do evento (presente, atraso, falta, falta justificada), para medir a frequência nos eventos.
 * Os perfis que já fazem a chamada dos ensaios ganham a dos eventos.
 */
return new class extends Migration
{
    private const PERMISSAO = 'eventos.chamada';

    public function up(): void
    {
        // Tabela filha de eventos: sem coral_id.
        Schema::create('evento_presencas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('coralista_id')->constrained('coralistas')->cascadeOnDelete();
            // Naipe do coralista no dia: o % por naipe não muda quando alguém troca de naipe depois.
            $table->foreignId('naipe_id')->constrained('naipes');
            $table->string('status');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['evento_id', 'coralista_id']);
            $table->index(['coralista_id', 'status']);
        });

        $this->ajustarPerfis(function (array $permissoes) {
            return in_array('ensaios.chamada', $permissoes, true) && ! in_array(self::PERMISSAO, $permissoes, true)
                ? [...$permissoes, self::PERMISSAO]
                : null;
        });
    }

    public function down(): void
    {
        $this->ajustarPerfis(fn (array $permissoes) => in_array(self::PERMISSAO, $permissoes, true)
            ? array_values(array_diff($permissoes, [self::PERMISSAO]))
            : null);

        Schema::dropIfExists('evento_presencas');
    }

    /** @param callable(list<string>): (list<string>|null) $novas null = não muda */
    private function ajustarPerfis(callable $novas): void
    {
        foreach (DB::table('perfis')->get(['id', 'permissoes']) as $perfil) {
            $permissoes = $novas(json_decode($perfil->permissoes, true) ?: []);

            if ($permissoes !== null) {
                DB::table('perfis')->where('id', $perfil->id)->update(['permissoes' => json_encode($permissoes)]);
            }
        }
    }
};
