<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vários corais: o coral, os perfis de acesso de cada coral e o vínculo da pessoa (usuário) com o coral.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corais', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('igreja')->nullable();
            $table->string('cidade')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('perfis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coral_id')->constrained('corais')->cascadeOnDelete();
            $table->string('nome', 60);
            $table->string('descricao', 255)->nullable();
            $table->json('permissoes');
            $table->boolean('so_proprio_naipe')->default(false);
            $table->boolean('administrador')->default(false);
            $table->timestamps();

            $table->unique(['coral_id', 'nome']);
        });

        Schema::create('coral_usuarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coral_id')->constrained('corais')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('perfil_id')->constrained('perfis')->restrictOnDelete();
            $table->foreignId('coralista_id')->nullable()->constrained('coralistas')->nullOnDelete();
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->unique(['coral_id', 'user_id']);
            $table->unique(['coral_id', 'coralista_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coral_usuarios');
        Schema::dropIfExists('perfis');
        Schema::dropIfExists('corais');
    }
};
