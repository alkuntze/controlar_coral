<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Grupos do coral no WhatsApp (geral, líderes, por naipe...). O link de convite abre a conversa do grupo.
        Schema::create('grupos_whatsapp', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->string('descricao')->nullable();
            $table->string('link_convite');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        // Registro do que foi mandado (e-mail) ou compartilhado (WhatsApp). Mensagem avulsa não tem "enviável".
        Schema::create('envios', function (Blueprint $table) {
            $table->id();
            $table->string('canal');
            $table->nullableMorphs('enviavel');
            $table->foreignId('grupo_whatsapp_id')->nullable()->constrained('grupos_whatsapp')->nullOnDelete();
            $table->text('texto');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['canal', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envios');
        Schema::dropIfExists('grupos_whatsapp');
    }
};
