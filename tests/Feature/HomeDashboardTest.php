<?php

namespace Tests\Feature;

use App\Models\AliquotaImposto;
use App\Models\Cliente;
use App\Models\Despesa;
use App\Models\DespesaFixa;
use App\Models\DespesaMensal;
use App\Models\Projeto;
use App\Models\Recebimento;
use App\Models\TipoProjeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        AliquotaImposto::create(['percentual' => 6.00, 'vigente_desde' => '2025-01-01', 'vigente_ate' => '2026-05-31']);
        AliquotaImposto::create(['percentual' => 4.50, 'vigente_desde' => '2026-06-01']);

        $cliente = Cliente::create(['nome' => 'João Silva']);
        $tipo = TipoProjeto::create(['nome' => 'Cozinha', 'ativo' => true]);

        // Projeto A: 10.000 a 6% (início em março). Material 3.000.
        $a = Projeto::create(['cliente_id' => $cliente->id, 'tipo_projeto_id' => $tipo->id, 'nome' => 'Projeto A', 'valor_final' => 10000, 'data_inicio' => '2026-03-10']);
        $this->recebimento($a, 5000, '2026-03-10');
        $this->recebimento($a, 5000, '2026-07-15');
        $this->despesa($a, 3000, '2026-03-12');
        $this->despesa($a, 999, '2026-03-12', 'imposto'); // ignorada: imposto é calculado

        // Projeto B: 20.000 a 4,5% (início em julho). Material 8.000.
        $b = Projeto::create(['cliente_id' => $cliente->id, 'tipo_projeto_id' => $tipo->id, 'nome' => 'Projeto B', 'valor_final' => 20000, 'data_inicio' => '2026-07-01']);
        $this->recebimento($b, 10000, '2026-07-01');
        $this->despesa($b, 8000, '2026-07-02');

        // Ano anterior: não entra no resumo de 2026
        $this->recebimento($b, 777, '2025-12-31');
    }

    public function test_resumo_do_ano_e_do_mes(): void
    {
        $data = $this->get('/home?mes=2026-07')->assertOk()->viewData('resumoAno');

        // Entrou 20.000; material 11.000; imposto: 5000*6% + 5000*6% + 10000*4,5% = 1.050
        $this->assertEquals(20000, $data['entrou']);
        $this->assertEquals(11000, $data['material']);
        $this->assertEquals(1050, $data['imposto']);
        $this->assertEquals(9000, $data['lucro_bruto']);
        $this->assertEquals(7950, $data['lucro_liquido']);

        $mes = $this->get('/home?mes=2026-07')->viewData('resumoMes');
        $this->assertEquals(15000, $mes['entrou']);
        $this->assertEquals(8000, $mes['material']);
        $this->assertEquals(750, $mes['imposto']);
        $this->assertEquals(6250, $mes['lucro_liquido']);
    }

    public function test_cards_dos_projetos_do_mes(): void
    {
        $response = $this->get('/home?mes=2026-07')->assertOk();
        $projetos = collect($response->viewData('projetosDoMes'))->keyBy('nome');

        $this->assertCount(2, $projetos);
        $this->assertSame('Projeto B', $response->viewData('projetosDoMes')[0]['nome']); // maior entrada no mês primeiro

        $a = $projetos['Projeto A'];
        $this->assertEquals(5000, $a['recebido_mes']);
        $this->assertEquals(10000, $a['recebido_total']);
        $this->assertEquals(3000, $a['material']);
        $this->assertEquals(600, $a['imposto']);
        $this->assertEquals(6400, $a['lucro_liquido']);
        $this->assertSame(100, $a['progresso']);

        $b = $projetos['Projeto B'];
        $this->assertEquals(900, $b['imposto']);
        $this->assertEquals(11100, $b['lucro_liquido']);
        $this->assertSame(54, $b['progresso']); // (10.000 + 777) / 20.000

        $response->assertSee('Projeto A')->assertSee('R$ 6.400,00');
    }

    public function test_mes_sem_entradas_mostra_estado_vazio(): void
    {
        $this->get('/home?mes=2026-02')
            ->assertOk()
            ->assertSee('Nenhuma entrada em Fevereiro.');
    }

    public function test_mes_invalido_usa_mes_atual(): void
    {
        $response = $this->get('/home?mes=2026-13')->assertOk();

        $this->assertTrue($response->viewData('mes')->isSameMonth(now()));
    }

    public function test_dinheiro_e_cheque_nao_pagam_imposto(): void
    {
        $cliente = Cliente::first();
        // 10.000 a 4,5%: 4.000 em dinheiro + 2.000 em cheque + 4.000 no pix.
        $c = Projeto::create(['cliente_id' => $cliente->id, 'tipo_projeto_id' => TipoProjeto::first()->id, 'nome' => 'Projeto C', 'valor_final' => 10000, 'data_inicio' => '2026-08-01']);
        $this->recebimento($c, 4000, '2026-08-05', 'dinheiro');
        $this->recebimento($c, 2000, '2026-08-06', 'cheque');
        $this->recebimento($c, 4000, '2026-08-07', 'pix');

        $response = $this->get('/home?mes=2026-08')->assertOk();

        // Só o pix paga imposto: 4.000 × 4,5% = 180
        $this->assertEquals(180, $response->viewData('resumoMes')['imposto']);

        $card = collect($response->viewData('projetosDoMes'))->firstWhere('nome', 'Projeto C');
        $this->assertEquals(6000, $card['recebido_isento']);
        $this->assertEquals(180, $card['imposto']);
        $this->assertEquals(9820, $card['lucro_liquido']);
        $this->assertEquals(4000, $response->viewData('resumoMes')['base_imposto']);
        $this->assertEquals(4000, $card['base_imposto_mes']);
        $this->assertEquals(180, $card['imposto_mes']);
        $response->assertSee('recebidos (fora dinheiro/cheque)');

        // Mesmo cálculo na tela do projeto
        $this->get(route('projetos.show', $c))->assertOk()
            ->assertSee('R$ 180,00')
            ->assertSee('exceto dinheiro/cheque (R$ 6.000,00)');
    }

    private function recebimento(Projeto $projeto, float $valor, string $data, string $forma = 'pix'): void
    {
        Recebimento::create(['projeto_id' => $projeto->id, 'valor' => $valor, 'forma_pagamento' => $forma, 'data_recebimento' => $data]);
    }

    public function test_card_mostra_imposto_do_mes_sobre_o_que_entrou_e_total_de_despesas(): void
    {
        // Projeto de 15.000 a 4,5% que recebeu só 5.000 em agosto.
        $p = Projeto::create(['cliente_id' => Cliente::first()->id, 'tipo_projeto_id' => TipoProjeto::first()->id, 'nome' => 'Projeto 15k', 'valor_final' => 15000, 'data_inicio' => '2026-08-01']);
        $this->recebimento($p, 5000, '2026-08-10', 'pix');
        $this->despesa($p, 2000, '2026-08-02', 'material');
        $this->despesa($p, 500, '2026-08-03', 'frete');

        $response = $this->get('/home?mes=2026-08')->assertOk();
        $card = collect($response->viewData('projetosDoMes'))->firstWhere('nome', 'Projeto 15k');

        $this->assertEquals(5000, $card['base_imposto_mes']);
        $this->assertEquals(225, $card['imposto_mes']);
        $this->assertEquals(15000, $card['base_imposto']);
        $this->assertEquals(675, $card['imposto']);
        $this->assertEquals(2500, $card['material']);
        $this->assertSame(2, $card['despesas_qtd']);
        $this->assertEquals(5000, $response->viewData('resumoMes')['base_imposto']);
        $response->assertSee('Despesas do projeto')->assertSee('2 lançamentos')->assertSee('R$ 225,00');
    }

    public function test_detalhes_do_mes_listam_os_lancamentos_de_cada_valor(): void
    {
        $c = Projeto::create(['cliente_id' => Cliente::first()->id, 'tipo_projeto_id' => TipoProjeto::first()->id, 'nome' => 'Projeto Detalhe', 'valor_final' => 10000, 'data_inicio' => '2026-08-01']);
        $this->recebimento($c, 4000, '2026-08-05', 'pix');
        $this->recebimento($c, 1000, '2026-08-06', 'dinheiro');
        Despesa::create(['projeto_id' => $c->id, 'categoria' => 'material', 'descricao' => 'MDF branco', 'valor' => 1200, 'data_despesa' => '2026-08-03']);
        DespesaMensal::create(['categoria' => 'combustivel', 'descricao' => 'Gasolina', 'valor' => 300, 'competencia' => '2026-08-01']);
        DespesaFixa::create(['descricao' => 'Aluguel', 'valor' => 2000, 'vigente_desde' => '2026-01-01']);

        $response = $this->get('/home?mes=2026-08')->assertOk();
        $detalhes = $response->viewData('detalhesMes');

        $this->assertCount(2, $detalhes['entrou']);
        $this->assertSame('Projeto Detalhe', $detalhes['entrou'][0]['projeto']);
        $this->assertSame('Pix', $detalhes['entrou'][0]['forma']);

        $this->assertEquals(180, $detalhes['imposto'][0]['imposto']); // 4.000 × 4,5%
        $this->assertTrue($detalhes['imposto'][1]['isento']);
        $this->assertEquals(0, $detalhes['imposto'][1]['imposto']);

        $this->assertCount(1, $detalhes['material']);
        $this->assertSame('MDF branco', $detalhes['material'][0]['descricao']);

        $this->assertEqualsCanonicalizing(['Aluguel', 'Gasolina'], array_column($detalhes['empresa'], 'descricao'));
        $this->assertEquals($response->viewData('resumoMes')['despesas_empresa'], array_sum(array_column($detalhes['empresa'], 'valor')));

        $response->assertSee('MDF branco')->assertSee('Gasolina')->assertSee("open-detalhe-mes", false);
    }

    private function despesa(Projeto $projeto, float $valor, string $data, string $categoria = 'material'): void
    {
        Despesa::create(['projeto_id' => $projeto->id, 'categoria' => $categoria, 'valor' => $valor, 'data_despesa' => $data]);
    }
}
