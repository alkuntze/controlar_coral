<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('naipes', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('sigla', 3)->unique();
            $table->smallInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('subnaipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('naipe_id')->constrained('naipes')->cascadeOnDelete();
            $table->string('nome');
            $table->smallInteger('ordem')->default(0);
            $table->timestamps();

            $table->unique(['naipe_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subnaipes');
        Schema::dropIfExists('naipes');
    }
};
