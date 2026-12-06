<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Solistas: marca no coralista e vínculo com as obras do repertório. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coralistas', function (Blueprint $table) {
            $table->boolean('solista')->default(false)->after('subnaipe_id');
        });

        Schema::create('obra_solistas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            $table->foreignId('coralista_id')->constrained('coralistas')->cascadeOnDelete();
            $table->string('observacao', 120)->nullable();
            $table->unsignedSmallInteger('ordem');
            $table->timestamps();

            $table->unique(['obra_id', 'coralista_id']);
            $table->index('coralista_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obra_solistas');

        Schema::table('coralistas', function (Blueprint $table) {
            $table->dropColumn('solista');
        });
    }
};
