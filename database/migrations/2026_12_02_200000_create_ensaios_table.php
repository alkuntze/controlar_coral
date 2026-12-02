<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ensaios', function (Blueprint $table) {
            $table->id();
            $table->date('data')->index();
            $table->time('hora_inicio');
            $table->time('hora_fim')->nullable();
            $table->string('local')->nullable();
            $table->text('observacoes')->nullable();
            $table->boolean('cancelado')->default(false);
            $table->timestamps();
        });

        Schema::create('presencas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ensaio_id')->constrained('ensaios')->cascadeOnDelete();
            $table->foreignId('coralista_id')->constrained('coralistas')->cascadeOnDelete();
            // Naipe do coralista no dia da chamada: o % por naipe não muda quando alguém troca de naipe depois.
            $table->foreignId('naipe_id')->constrained('naipes');
            $table->string('status');
            $table->string('observacao')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['ensaio_id', 'coralista_id']);
            $table->index(['coralista_id', 'status']);
        });

        Schema::create('ausencias_avisadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coralista_id')->constrained('coralistas')->cascadeOnDelete();
            $table->date('data_inicio');
            $table->date('data_fim');
            $table->string('motivo')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['data_inicio', 'data_fim']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ausencias_avisadas');
        Schema::dropIfExists('presencas');
        Schema::dropIfExists('ensaios');
    }
};
