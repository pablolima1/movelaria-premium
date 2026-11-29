<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Desconto em % dado ao cliente e o valor em R$ que ele representa.
     * `valor_final` continua sendo o valor já com desconto (o que o cliente paga);
     * o valor cheio é valor_final + desconto.
     */
    public function up(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->decimal('desconto_percentual', 5, 2)->nullable()->after('valor_final');
            $table->decimal('desconto', 12, 2)->nullable()->after('desconto_percentual');
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropColumn(['desconto_percentual', 'desconto']);
        });
    }
};
