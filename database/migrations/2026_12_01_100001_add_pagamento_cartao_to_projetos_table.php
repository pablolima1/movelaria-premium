<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            // Pagamento na maquininha. A taxa é gravada no projeto (fica fixa
            // mesmo se a tabela da maquininha mudar depois).
            $table->foreignId('maquininha_bandeira_id')->nullable()->after('primeiro_vencimento')
                ->constrained('maquininha_bandeiras')->nullOnDelete();
            $table->string('cartao_descricao')->nullable()->after('maquininha_bandeira_id');
            $table->unsignedTinyInteger('cartao_parcelas')->nullable()->after('cartao_descricao');
            $table->decimal('cartao_taxa_percentual', 5, 2)->nullable()->after('cartao_parcelas');
            $table->string('cartao_repasse', 20)->nullable()->after('cartao_taxa_percentual');
            $table->decimal('cartao_valor', 12, 2)->nullable()->after('cartao_repasse');
            $table->decimal('cartao_taxa', 12, 2)->nullable()->after('cartao_valor');
            $table->decimal('cartao_acrescimo', 12, 2)->nullable()->after('cartao_taxa');
        });
    }

    public function down(): void
    {
        Schema::table('projetos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('maquininha_bandeira_id');
            $table->dropColumn([
                'cartao_descricao', 'cartao_parcelas', 'cartao_taxa_percentual', 'cartao_repasse',
                'cartao_valor', 'cartao_taxa', 'cartao_acrescimo',
            ]);
        });
    }
};
