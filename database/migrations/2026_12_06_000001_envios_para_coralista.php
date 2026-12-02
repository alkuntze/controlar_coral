<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mensagem individual no WhatsApp (wa.me): registra para qual coralista foi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('envios', function (Blueprint $table) {
            $table->foreignId('coralista_id')->nullable()->after('grupo_whatsapp_id')->constrained('coralistas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('envios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coralista_id');
        });
    }
};
