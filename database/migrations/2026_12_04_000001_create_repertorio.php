<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obras', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->string('compositor')->nullable();
            $table->string('arranjador')->nullable();
            $table->string('formacao')->nullable();
            $table->string('idioma')->nullable();
            $table->string('status')->index();
            $table->text('observacoes')->nullable();
            // Título, compositor e arranjador em minúsculas e sem acento: "gloria" acha "Glória".
            $table->text('busca')->default('');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
            DB::statement('CREATE INDEX obras_busca_trgm ON obras USING gin (busca gin_trgm_ops)');
        }

        Schema::create('ocasioes', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->smallInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('obra_ocasiao', function (Blueprint $table) {
            $table->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            $table->foreignId('ocasiao_id')->constrained('ocasioes')->cascadeOnDelete();
            $table->primary(['obra_id', 'ocasiao_id']);
        });

        Schema::create('obra_arquivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            $table->string('tipo');
            $table->foreignId('naipe_id')->nullable()->constrained('naipes')->nullOnDelete();
            $table->foreignId('subnaipe_id')->nullable()->constrained('subnaipes')->nullOnDelete();
            $table->string('titulo');
            $table->string('path');
            $table->string('mime');
            $table->unsignedBigInteger('tamanho');
            $table->string('token_publico', 32)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obra_arquivos');
        Schema::dropIfExists('obra_ocasiao');
        Schema::dropIfExists('ocasioes');
        Schema::dropIfExists('obras');
    }
};
