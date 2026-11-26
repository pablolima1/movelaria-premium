<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Despesas fixas (ex.: aluguel): valem todo mês, de vigente_desde até vigente_ate.
        // Uma mudança de valor encerra o registro atual e cria outro, preservando o histórico.
        // Meses guardados sempre como o 1º dia do mês.
        Schema::create('despesas_fixas', function (Blueprint $table) {
            $table->id();
            $table->string('descricao');
            $table->decimal('valor', 12, 2);
            $table->date('vigente_desde');
            $table->date('vigente_ate')->nullable();
            $table->timestamps();

            $table->index(['vigente_desde', 'vigente_ate']);
        });

        // Despesas lançadas mês a mês (ex.: gasolina, funcionários).
        Schema::create('despesas_mensais', function (Blueprint $table) {
            $table->id();
            $table->string('categoria', 30);
            $table->string('descricao')->nullable();
            $table->decimal('valor', 12, 2);
            $table->date('competencia');
            $table->timestamps();

            $table->index('competencia');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('despesas_mensais');
        Schema::dropIfExists('despesas_fixas');
    }
};
