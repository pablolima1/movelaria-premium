<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maquininhas', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->boolean('ativa')->default(true);
            $table->timestamps();
        });

        // Grupo de bandeiras com a mesma tabela de taxas (ex.: "Visa / Mastercard").
        Schema::create('maquininha_bandeiras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maquininha_id')->constrained('maquininhas')->cascadeOnDelete();
            $table->string('nome');
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->timestamps();
        });

        // parcelas = 0 representa o débito; 1..12 o crédito em N vezes.
        Schema::create('maquininha_taxas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maquininha_bandeira_id')->constrained('maquininha_bandeiras')->cascadeOnDelete();
            $table->unsignedTinyInteger('parcelas');
            $table->decimal('percentual', 5, 2);
            $table->timestamps();

            $table->unique(['maquininha_bandeira_id', 'parcelas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maquininha_taxas');
        Schema::dropIfExists('maquininha_bandeiras');
        Schema::dropIfExists('maquininhas');
    }
};
