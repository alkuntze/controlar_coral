<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo');
            $table->string('titulo');
            $table->date('data')->index();
            $table->time('hora_inicio');
            $table->time('horario_chegada')->nullable();
            $table->string('local')->nullable();
            $table->string('traje')->nullable();
            $table->foreignId('ocasiao_id')->nullable()->constrained('ocasioes')->nullOnDelete();
            $table->text('observacoes')->nullable();
            $table->unsignedSmallInteger('palco_fileiras')->nullable();
            $table->unsignedSmallInteger('palco_colunas')->nullable();
            $table->timestamps();
        });

        // Setlist. A mesma obra pode aparecer duas vezes (ex.: entrada e final).
        Schema::create('evento_obras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('obra_id')->constrained('obras')->restrictOnDelete();
            $table->unsignedSmallInteger('ordem');
            $table->string('observacao')->nullable();
            $table->timestamps();
            $table->unique(['evento_id', 'ordem']);
        });

        Schema::create('evento_escalas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('coralista_id')->constrained('coralistas')->cascadeOnDelete();
            $table->string('confirmacao')->default('pendente');
            $table->timestamp('confirmado_em')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['evento_id', 'coralista_id']);
        });

        Schema::create('evento_posicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evento_id')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('coralista_id')->constrained('coralistas')->cascadeOnDelete();
            $table->unsignedSmallInteger('fileira');
            $table->unsignedSmallInteger('coluna');
            $table->timestamps();
            $table->unique(['evento_id', 'fileira', 'coluna']);
            $table->unique(['evento_id', 'coralista_id']);
        });

        Schema::create('avisos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->text('corpo');
            $table->boolean('para_todos')->default(true);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('email_enviado_em')->nullable();
            $table->timestamps();
        });

        Schema::create('aviso_naipe', function (Blueprint $table) {
            $table->foreignId('aviso_id')->constrained('avisos')->cascadeOnDelete();
            $table->foreignId('naipe_id')->constrained('naipes')->cascadeOnDelete();
            $table->primary(['aviso_id', 'naipe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aviso_naipe');
        Schema::dropIfExists('avisos');
        Schema::dropIfExists('evento_posicoes');
        Schema::dropIfExists('evento_escalas');
        Schema::dropIfExists('evento_obras');
        Schema::dropIfExists('eventos');
    }
};
