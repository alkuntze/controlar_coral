<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cada tabela "raiz" passa a dizer de qual coral é o registro. As tabelas filhas (subnaipes, presenças,
 * escalas…) seguem a tabela pai. A coluna nasce nullable; a migration seguinte preenche e, no PostgreSQL,
 * torna obrigatória. Os campos únicos passam a valer dentro do coral.
 */
return new class extends Migration
{
    /** @var list<string> */
    public const TABELAS = [
        'naipes', 'coralistas', 'ensaios', 'ausencias_avisadas', 'obras', 'ocasioes',
        'eventos', 'avisos', 'grupos_whatsapp', 'envios', 'atividades',
    ];

    /** @var array<string, string> tabela => coluna que era única no sistema todo */
    private const UNICOS = [
        'naipes' => 'sigla',
        'ocasioes' => 'nome',
        'grupos_whatsapp' => 'nome',
    ];

    public function up(): void
    {
        foreach (self::TABELAS as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->foreignId('coral_id')->nullable()->after('id')->constrained('corais')->restrictOnDelete();
                $table->index('coral_id');
            });
        }

        foreach (self::UNICOS as $tabela => $coluna) {
            Schema::table($tabela, function (Blueprint $table) use ($coluna) {
                $table->dropUnique([$coluna]);
                $table->unique(['coral_id', $coluna]);
            });
        }
    }

    public function down(): void
    {
        foreach (self::UNICOS as $tabela => $coluna) {
            Schema::table($tabela, function (Blueprint $table) use ($coluna) {
                $table->dropUnique(['coral_id', $coluna]);
                $table->unique($coluna);
            });
        }

        foreach (self::TABELAS as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropIndex(['coral_id']);
                $table->dropConstrainedForeignId('coral_id');
            });
        }
    }
};
