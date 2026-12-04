<?php

namespace Tests\Feature;

use App\Enums\CategoriaDespesa;
use App\Models\AliquotaImposto;
use App\Models\Cliente;
use App\Models\Maquininha;
use App\Models\MaquininhaBandeira;
use App\Models\MaquininhaTaxa;
use App\Models\Projeto;
use App\Models\TipoProjeto;
use App\Models\User;
use App\Services\ProjetoFinanceiro;
use Database\Seeders\MaquininhaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjetoCartaoTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;

    private TipoProjeto $tipo;

    private MaquininhaBandeira $visa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        AliquotaImposto::create(['percentual' => 5.00, 'vigente_desde' => '2020-01-01']);
        $this->cliente = Cliente::create(['nome' => 'Maria Oliveira']);
        $this->tipo = TipoProjeto::create(['nome' => 'Cozinha', 'ativo' => true]);
        $this->seed(MaquininhaSeeder::class);
        $this->visa = MaquininhaBandeira::where('nome', 'Visa / Mastercard')->sole();
    }

    private function payload(array $override = []): array
    {
        return $override + [
            '_modal' => 'projeto-create',
            'nome' => 'Cozinha Maria',
            'cliente_id' => $this->cliente->id,
            'tipo_projeto_id' => $this->tipo->id,
            'status' => 'agendado',
            'valor_final' => '10.000,00',
            'condicao_pagamento' => 'cartao',
            'maquininha_bandeira_id' => $this->visa->id,
            'cartao_parcelas' => '10',
            'cartao_repasse' => 'comprador',
            'data_inicio' => '2026-12-01',
        ];
    }

    private function taxaDespesa(Projeto $projeto)
    {
        return $projeto->despesas()->where('categoria', CategoriaDespesa::TAXA_MAQUININHA)->first();
    }

    public function test_tela_de_projetos_mostra_opcao_cartao_com_bandeiras(): void
    {
        $this->get('/projetos')->assertOk()->assertSee('Cartão')->assertSee('Visa / Mastercard')->assertSee('Elo e outras');
    }

    public function test_comprador_paga_a_taxa_e_valor_do_projeto_inclui_acrescimo(): void
    {
        $this->post('/projetos', $this->payload())->assertSessionHasNoErrors();

        $projeto = Projeto::sole();
        // 10.000 / (1 - 8,49%) = 10.927,77; taxa 8,49% = 927,77
        $this->assertSame('10927.77', $projeto->valor_final);
        $this->assertSame('10927.77', $projeto->cartao_valor);
        $this->assertSame('927.77', $projeto->cartao_taxa);
        $this->assertSame('927.77', $projeto->cartao_acrescimo);
        $this->assertSame('8.49', $projeto->cartao_taxa_percentual);
        $this->assertSame('InfinitePay · Visa / Mastercard', $projeto->cartao_descricao);
        $this->assertSame(10000.0, $projeto->valorSemDesconto());
        $this->assertSame(0, $projeto->parcelas()->count());

        $despesa = $this->taxaDespesa($projeto);
        $this->assertSame('927.77', $despesa->valor);
        $this->assertSame('pago', $despesa->status);

        $f = app(ProjetoFinanceiro::class)->resumo($projeto->fresh());
        $this->assertSame(10927.77, $f['valor_total']);
        $this->assertSame(546.39, $f['imposto']); // imposto sobre o valor cobrado
        $this->assertSame(round(10927.77 - 927.77 - 546.39, 2), $f['lucro_liquido']);

        $this->get(route('projetos.show', $projeto))->assertOk()
            ->assertSee('Cartão 10x de R$ 1.092,78')
            ->assertSee('Automática');
    }

    public function test_empresa_absorve_taxa_com_desconto_e_entrada(): void
    {
        $this->post('/projetos', $this->payload([
            'cartao_repasse' => 'empresa',
            'cartao_parcelas' => '0',
            'desconto_percentual' => '10',
            'entrada_valor' => '1.000,00',
            'entrada_forma_pagamento' => 'pix',
            'entrada_data' => '2026-12-01',
        ]))->assertSessionHasNoErrors();

        $projeto = Projeto::sole();
        // 10.000 - 10% = 9.000; entrada 1.000 => 8.000 no débito a 0,79%
        $this->assertSame('9000.00', $projeto->valor_final);
        $this->assertSame('8000.00', $projeto->cartao_valor);
        $this->assertSame('63.20', $projeto->cartao_taxa);
        $this->assertSame('0.00', $projeto->cartao_acrescimo);
        $this->assertSame('Débito', $projeto->cartaoModalidadeLabel());
        $this->assertSame('63.20', $this->taxaDespesa($projeto)->valor);
    }

    public function test_validacoes_do_cartao(): void
    {
        $this->post('/projetos', $this->payload(['valor_final' => '', 'maquininha_bandeira_id' => '', 'cartao_parcelas' => '', 'cartao_repasse' => '']))
            ->assertSessionHasErrors(['valor_final', 'maquininha_bandeira_id', 'cartao_parcelas', 'cartao_repasse']);

        MaquininhaTaxa::where('maquininha_bandeira_id', $this->visa->id)->where('parcelas', 10)->delete();
        $this->post('/projetos', $this->payload())->assertSessionHasErrors('cartao_parcelas');

        Maquininha::query()->update(['ativa' => false]);
        $this->post('/projetos', $this->payload(['cartao_parcelas' => '1']))->assertSessionHasErrors('maquininha_bandeira_id');

        $this->assertSame(0, Projeto::count());
    }

    public function test_edicao_mantem_taxa_gravada_e_recalcula_ao_mudar(): void
    {
        $this->post('/projetos', $this->payload());
        $projeto = Projeto::sole();

        // Tabela muda depois: o projeto continua com a taxa gravada.
        MaquininhaTaxa::where('maquininha_bandeira_id', $this->visa->id)->where('parcelas', 10)->update(['percentual' => 20]);

        $edit = ['_modal' => 'projeto-edit'] + $this->payload(['valor_final' => '10.000,00']);
        $this->put(route('projetos.update', $projeto), $edit)->assertSessionHasNoErrors();
        $this->assertSame('10927.77', $projeto->fresh()->valor_final);
        $this->assertSame('8.49', $projeto->fresh()->cartao_taxa_percentual);

        // Trocar a modalidade usa a tabela atual.
        $this->put(route('projetos.update', $projeto), ['cartao_parcelas' => '1'] + $edit)->assertSessionHasNoErrors();
        $projeto->refresh();
        $this->assertSame('2.79', $projeto->cartao_taxa_percentual);
        $this->assertSame('10287.01', $projeto->valor_final);
        $this->assertSame(1, $projeto->despesas()->count());

        // Voltar para à vista remove os dados do cartão e a despesa da taxa.
        $this->put(route('projetos.update', $projeto), ['condicao_pagamento' => 'a_vista'] + $edit)->assertSessionHasNoErrors();
        $projeto->refresh();
        $this->assertSame('10000.00', $projeto->valor_final);
        $this->assertNull($projeto->cartao_taxa);
        $this->assertNull($this->taxaDespesa($projeto));
    }

    public function test_despesa_da_taxa_nao_pode_ser_alterada_manualmente(): void
    {
        $this->post('/projetos', $this->payload());
        $projeto = Projeto::sole();
        $despesa = $this->taxaDespesa($projeto);

        $this->delete(route('projetos.despesas.destroy', [$projeto, $despesa]))->assertSessionHas('error');
        $this->assertModelExists($despesa);
    }

    public function test_excluir_bandeira_mantem_taxa_gravada_no_projeto(): void
    {
        $this->post('/projetos', $this->payload());
        $this->visa->delete();

        $projeto = Projeto::sole();
        $this->assertNull($projeto->maquininha_bandeira_id);
        $this->assertSame('927.77', $projeto->cartao_taxa);
        $this->get(route('projetos.show', $projeto))->assertOk();
    }
}
