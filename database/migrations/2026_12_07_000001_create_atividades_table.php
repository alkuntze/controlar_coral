<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log do sistema: quem fez o quê, quando, de onde, com os valores antes e depois.
 * Só recebe inserções; nada no sistema altera ou apaga um registro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atividades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->index()->constrained()->nullOnDelete();
            // Nome de quem fez, guardado na hora: continua legível se o usuário mudar de nome ou for excluído.
            $table->string('usuario_nome')->nullable();
            $table->string('acao', 30)->index();
            // Registro afetado (alias do morph map) e a descrição dele na hora da ação.
            $table->string('alvo_tipo', 40)->nullable();
            $table->unsignedBigInteger('alvo_id')->nullable();
            $table->string('alvo_descricao')->nullable();
            $table->jsonb('antes')->nullable();
            $table->jsonb('depois')->nullable();
            $table->jsonb('detalhes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('metodo', 10)->nullable();
            $table->string('url', 1000)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['alvo_tipo', 'alvo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atividades');
    }
};
