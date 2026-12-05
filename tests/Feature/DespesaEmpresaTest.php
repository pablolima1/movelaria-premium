<?php

namespace Tests\Feature;

use App\Models\AliquotaImposto;
use App\Models\Cliente;
use App\Models\DespesaFixa;
use App\Models\DespesaMensal;
use App\Models\Projeto;
use App\Models\Recebimento;
use App\Models\TipoProjeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DespesaEmpresaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-26 10:00:00');
        $this->actingAs(User::factory()->create());
    }

    public function test_cadastra_despesa_fixa_a_partir_do_mes(): void
    {
        $this->post('/despesas-empresa/fixas', [
            'descricao' => 'Aluguel', 'valor' => '2.500,00', 'vigente_desde' => '2026-03', '_mes' => '2026-03',
        ])->assertRedirect(route('despesas-empresa.index', ['mes' => '2026-03']))->assertSessionHasNoErrors();

        $fixa = DespesaFixa::sole();
        $this->assertSame('2026-03-01', $fixa->vigente_desde->toDateString());
        $this->assertNull($fixa->vigente_ate);
        $this->assertEquals(2500, $fixa->valor);

        $this->get('/despesas-empresa?mes=2026-02')->assertOk()->assertViewHas('fixas', fn ($f) => $f->isEmpty());
        $this->get('/despesas-empresa?mes=2026-09')->assertOk()->assertSee('Aluguel')
            ->assertViewHas('totais', fn ($t) => $t['fixas'] == 2500);
    }

    public function test_alterar_valor_preserva_meses_anteriores(): void
    {
        $fixa = DespesaFixa::create(['descricao' => 'Aluguel', 'valor' => 2000, 'vigente_desde' => '2026-01-01']);

        $this->put("/despesas-empresa/fixas/{$fixa->id}", [
            'descricao' => 'Aluguel', 'valor' => '2.300,00', 'vigente_desde' => '2026-07',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-06-01', $fixa->fresh()->vigente_ate->toDateString());
        $nova = DespesaFixa::whereKeyNot($fixa->id)->sole();
        $this->assertSame('2026-07-01', $nova->vigente_desde->toDateString());
        $this->assertNull($nova->vigente_ate);

        $this->get('/despesas-empresa?mes=2026-06')->assertViewHas('totais', fn ($t) => $t['fixas'] == 2000);
        $this->get('/despesas-empresa?mes=2026-07')->assertViewHas('totais', fn ($t) => $t['fixas'] == 2300);
    }

    public function test_alterar_no_proprio_mes_de_inicio_corrige_o_valor(): void
    {
        $fixa = DespesaFixa::create(['descricao' => 'Aluguel', 'valor' => 2000, 'vigente_desde' => '2026-05-01']);

        $this->put("/despesas-empresa/fixas/{$fixa->id}", [
            'descricao' => 'Aluguel galpão', 'valor' => '2.100,00', 'vigente_desde' => '2026-05',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, DespesaFixa::count());
        $this->assertEquals(2100, $fixa->fresh()->valor);
        $this->assertSame('Aluguel galpão', $fixa->fresh()->descricao);
    }

    public function test_encerrar_despesa_fixa(): void
    {
        $fixa = DespesaFixa::create(['descricao' => 'Aluguel', 'valor' => 2000, 'vigente_desde' => '2026-05-01']);

        $this->patch("/despesas-empresa/fixas/{$fixa->id}/encerrar", ['ultimo_mes' => '2026-04', '_modal' => 'fixa-encerrar'])
            ->assertSessionHasErrors('ultimo_mes');

        $this->patch("/despesas-empresa/fixas/{$fixa->id}/encerrar", ['ultimo_mes' => '2026-08'])->assertSessionHasNoErrors();

        $this->get('/despesas-empresa?mes=2026-08')->assertViewHas('fixas', fn ($f) => $f->count() === 1);
        $this->get('/despesas-empresa?mes=2026-09')->assertViewHas('fixas', fn ($f) => $f->isEmpty());
    }

    public function test_lanca_edita_e_exclui_despesa_do_mes(): void
    {
        $this->post('/despesas-empresa/mensais', [
            'categoria' => 'combustivel', 'valor' => '450,00', 'competencia' => '2026-10', 'descricao' => '',
        ])->assertSessionHasNoErrors();

        $mensal = DespesaMensal::sole();
        $this->assertSame('2026-10-01', $mensal->competencia->toDateString());
        $this->assertNull($mensal->descricao);

        $this->put("/despesas-empresa/mensais/{$mensal->id}", [
            'categoria' => 'funcionarios', 'valor' => '1.800,00', 'competencia' => '2026-10', 'descricao' => 'Salário João',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(1800, $mensal->fresh()->valor);

        $this->get('/despesas-empresa?mes=2026-10')->assertOk()->assertSee('Funcionários')->assertSee('Salário João');

        $this->delete("/despesas-empresa/mensais/{$mensal->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, DespesaMensal::count());
    }

    public function test_validacoes(): void
    {
        $this->post('/despesas-empresa/fixas', ['descricao' => '', 'valor' => '0', 'vigente_desde' => 'abc'])
            ->assertSessionHasErrors(['descricao', 'valor', 'vigente_desde']);

        $this->post('/despesas-empresa/mensais', ['categoria' => 'xyz', 'valor' => '', 'competencia' => ''])
            ->assertSessionHasErrors(['categoria', 'valor', 'competencia']);
    }

    public function test_erro_de_validacao_reabre_o_modal_com_a_mensagem(): void
    {
        $this->from('/despesas-empresa?mes=2026-10')->followingRedirects()
            ->post('/despesas-empresa/fixas', ['_modal' => 'fixa-create', 'descricao' => 'Aluguel', 'valor' => '0', 'vigente_desde' => '2026-10'])
            ->assertOk()
            ->assertSee('Informe um valor maior que zero.');

        $this->from('/despesas-empresa?mes=2026-10')->followingRedirects()
            ->post('/despesas-empresa/mensais', ['_modal' => 'mensal-create', 'categoria' => 'combustivel', 'valor' => '0', 'competencia' => '2026-10'])
            ->assertOk()
            ->assertSee('Informe um valor maior que zero.');
    }

    public function test_despesas_da_empresa_saem_do_lucro_do_mes_na_home(): void
    {
        AliquotaImposto::create(['percentual' => 0, 'vigente_desde' => '2020-01-01']);
        $projeto = Projeto::create([
            'cliente_id' => Cliente::create(['nome' => 'Ana'])->id,
            'tipo_projeto_id' => TipoProjeto::create(['nome' => 'Cozinha', 'ativo' => true])->id,
            'nome' => 'Cozinha Ana', 'valor_final' => 10000, 'data_inicio' => '2026-10-01',
        ]);
        Recebimento::create(['projeto_id' => $projeto->id, 'valor' => 10000, 'data_recebimento' => '2026-10-05', 'forma_pagamento' => 'pix']);

        DespesaFixa::create(['descricao' => 'Aluguel', 'valor' => 2000, 'vigente_desde' => '2026-09-01']);
        DespesaMensal::create(['categoria' => 'combustivel', 'valor' => 300, 'competencia' => '2026-10-01']);
        DespesaMensal::create(['categoria' => 'funcionarios', 'valor' => 1500, 'competencia' => '2026-10-01']);

        $mes = $this->get('/home?mes=2026-10')->assertOk()->viewData('resumoMes');
        $this->assertEquals(3800, $mes['despesas_empresa']);
        $this->assertEquals(10000, $mes['lucro_bruto']);
        $this->assertEquals(6200, $mes['lucro_liquido']);

        // Ano: aluguel de set, out e nov (mês atual); dezembro ainda não aconteceu.
        $ano = $this->get('/home?mes=2026-10')->viewData('resumoAno');
        $this->assertEquals(6000, $ano['despesas_fixas']);
        $this->assertEquals(1800, $ano['despesas_mensais']);
        $this->assertEquals(10000 - 7800, $ano['lucro_liquido']);
    }

    public function test_despesa_fixa_aparece_em_mes_futuro_na_home(): void
    {
        // Hoje é 11/2026; fixa vigente desde 11/2026, consultando 2027.
        DespesaFixa::create(['descricao' => 'Aluguel', 'valor' => 2000, 'vigente_desde' => '2026-11-01']);

        $jan = $this->get('/home?mes=2027-01')->assertOk();
        $this->assertEquals(2000, $jan->viewData('resumoMes')['despesas_fixas']);
        $this->assertEquals(2000, $jan->viewData('resumoAno')['despesas_fixas']);

        // Ano até o mês visualizado: jan, fev e mar.
        $mar = $this->get('/home?mes=2027-03')->assertOk();
        $this->assertEquals(2000, $mar->viewData('resumoMes')['despesas_fixas']);
        $this->assertEquals(6000, $mar->viewData('resumoAno')['despesas_fixas']);
    }
}
