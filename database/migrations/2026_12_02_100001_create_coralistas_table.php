<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coralistas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('email')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->date('data_nascimento')->nullable();
            $table->string('foto_path')->nullable();
            $table->date('data_entrada');
            $table->foreignId('naipe_id')->constrained('naipes');
            $table->foreignId('subnaipe_id')->nullable()->constrained('subnaipes')->nullOnDelete();
            $table->string('situacao')->index();
            $table->text('observacoes')->nullable();
            $table->timestamp('consentimento_em')->nullable();
            $table->string('consentimento_versao')->nullable();
            $table->timestamp('anonimizado_em')->nullable();
            $table->timestamps();

            $table->index('naipe_id');
        });

        // Aniversariantes: busca por mês/dia de nascimento.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX coralistas_aniversario_index ON coralistas ((extract(month from data_nascimento)), (extract(day from data_nascimento)))');
        }

        Schema::create('coralista_naipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coralista_id')->constrained('coralistas')->cascadeOnDelete();
            $table->foreignId('naipe_id')->constrained('naipes');
            $table->foreignId('subnaipe_id')->nullable()->constrained('subnaipes')->nullOnDelete();
            $table->date('inicio');
            $table->date('fim')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('coralista_situacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coralista_id')->constrained('coralistas')->cascadeOnDelete();
            $table->string('situacao');
            $table->date('inicio');
            $table->string('motivo')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coralista_situacoes');
        Schema::dropIfExists('coralista_naipes');
        Schema::dropIfExists('coralistas');
    }
};
