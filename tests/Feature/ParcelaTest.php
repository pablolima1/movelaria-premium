<?php

namespace Tests\Feature;

use App\Models\AliquotaImposto;
use App\Models\Cliente;
use App\Models\Parcela;
use App\Models\Projeto;
use App\Models\TipoProjeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ParcelaTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $cliente;

    private TipoProjeto $tipo;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-24');
        $this->actingAs(User::factory()->create());
        AliquotaImposto::create(['percentual' => 5.00, 'vigente_desde' => '2020-01-01']);
        $this->cliente = Cliente::create(['nome' => 'Maria Oliveira', 'telefone' => '(11) 98888-7777']);
        $this->tipo = TipoProjeto::create(['nome' => 'Cozinha', 'ativo' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function dados(array $attrs = []): array
    {
        return $attrs + [
            'nome' => 'Cozinha Maria',
            'cliente_id' => $this->cliente->id,
            'tipo_projeto_id' => $this->tipo->id,
            'status' => 'agendado',
            'valor_final' => '10.000,00',
            'condicao_pagamento' => 'parcelado',
            'numero_parcelas' => 3,
            'primeiro_vencimento' => '2026-01-31',
        ];
    }

    private function criar(array $attrs = []): Projeto
    {
        $this->post('/projetos', $this->dados($attrs))->assertSessionHasNoErrors();

        return Projeto::latest('id')->firstOrFail();
    }

    public function test_gera_parcelas_mensais_com_centavos_na_ultima(): void
    {
        $projeto = $this->criar();

        $parcelas = $projeto->parcelas()->get();
        $this->assertSame([1, 2, 3], $parcelas->pluck('numero')->all());
        $this->assertSame(['3333.33', '3333.33', '3333.34'], $parcelas->pluck('valor')->all());
        // Fim de mês não "pula" fevereiro
        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31'], $parcelas->map(fn ($p) => $p->vencimento->toDateString())->all());
    }

    public function test_a_vista_nao_gera_parcelas(): void
    {
        $projeto = $this->criar(['condicao_pagamento' => 'a_vista']);

        $this->assertSame(0, $projeto->parcelas()->count());
    }

    public function test_receber_parcela_lanca_recebimento_e_excluir_reabre(): void
    {
        $projeto = $this->criar();
        $parcela = $projeto->parcelas()->first();

        $this->from('/cobrancas')
            ->post("/parcelas/{$parcela->id}/receber", ['data_recebimento' => '2026-01-30', 'forma_pagamento' => 'pix'])
            ->assertRedirect('/cobrancas')
            ->assertSessionHas('success');

        $parcela->refresh();
        $this->assertTrue($parcela->isPaga());
        $this->assertSame('3333.33', $parcela->recebimento->valor);
        $this->assertSame('Parcela 1 de 3', $parcela->recebimento->observacoes);

        // Não recebe duas vezes
        $this->post("/parcelas/{$parcela->id}/receber", ['data_recebimento' => '2026-01-30', 'forma_pagamento' => 'pix'])
            ->assertSessionHasErrors('parcela');

        // Excluir o recebimento reabre a parcela
        $this->delete("/projetos/{$projeto->id}/recebimentos/{$parcela->recebimento_id}");
        $this->assertFalse($parcela->fresh()->isPaga());
    }

    public function test_alterar_plano_preserva_parcelas_pagas(): void
    {
        $projeto = $this->criar();
        $primeira = $projeto->parcelas()->first();
        $this->post("/parcelas/{$primeira->id}/receber", ['data_recebimento' => '2026-01-30', 'forma_pagamento' => 'pix']);

        // Restante (6.666,67) em 4 parcelas -> total 5
        $this->put("/projetos/{$projeto->id}", $this->dados(['numero_parcelas' => 5]))->assertSessionHasNoErrors();

        $parcelas = $projeto->parcelas()->get();
        $this->assertSame([1, 2, 3, 4, 5], $parcelas->pluck('numero')->all());
        $this->assertTrue($parcelas[0]->isPaga());
        $this->assertSame($primeira->id, $parcelas[0]->id);
        $this->assertSame(['1666.66', '1666.66', '1666.66', '1666.69'], $parcelas->slice(1)->pluck('valor')->values()->all());

        // Não pode ter menos parcelas que as já pagas com saldo restante
        $this->put("/projetos/{$projeto->id}", $this->dados(['numero_parcelas' => 1]))->assertSessionHasErrors('numero_parcelas');

        // Mudar para à vista remove só as em aberto
        $this->put("/projetos/{$projeto->id}", $this->dados(['condicao_pagamento' => 'a_vista']))->assertSessionHasNoErrors();
        $this->assertSame([$primeira->id], $projeto->parcelas()->pluck('id')->all());
    }

    public function test_editar_outros_campos_nao_refaz_parcelas_remarcadas(): void
    {
        $projeto = $this->criar();
        $segunda = $projeto->parcelas()->where('numero', 2)->first();

        $this->patch("/parcelas/{$segunda->id}", ['vencimento' => '2026-03-15'])->assertSessionHasNoErrors();
        $this->put("/projetos/{$projeto->id}", $this->dados(['nome' => 'Cozinha Maria (ajustada)']))->assertSessionHasNoErrors();

        $this->assertSame('2026-03-15', $segunda->fresh()->vencimento->toDateString());
    }

    public function test_tela_de_cobrancas(): void
    {
        // Jan/2026 vencida (atrasada), fev e mar também já passaram em 24/11/2026; cria outro futuro
        $atrasado = $this->criar(['nome' => 'Closet atrasado']);
        $futuro = $this->criar(['nome' => 'Painel futuro', 'primeiro_vencimento' => '2026-12-10']);
        $cancelado = $this->criar(['nome' => 'Cancelado X', 'primeiro_vencimento' => '2026-12-10']);
        $cancelado->update(['status' => 'cancelado']);

        $this->get('/cobrancas')
            ->assertOk()
            ->assertSee('Closet atrasado')
            ->assertSee('Painel futuro')
            ->assertDontSee('href="'.route('projetos.show', $cancelado).'"', false)
            ->assertSee('R$ 10.000,00') // em atraso
            ->assertSee('wa.me/5511988887777', false)
            ->assertSeeInOrder(['Closet atrasado', 'Painel futuro']);

        // (o nome também aparece no seletor do "+ Lançar"; por isso verifica o link)
        $this->get('/cobrancas?aba=atrasadas')
            ->assertSee('href="'.route('projetos.show', $atrasado).'"', false)
            ->assertDontSee('href="'.route('projetos.show', $futuro).'"', false);

        $parcela = $futuro->parcelas()->first();
        $this->post("/parcelas/{$parcela->id}/receber", ['data_recebimento' => '2026-11-24', 'forma_pagamento' => 'boleto']);
        $this->get('/cobrancas?aba=pagas')->assertSee('Painel futuro')->assertSee('Recebida em 24/11/2026');

        $this->get("/projetos/{$atrasado->id}")->assertOk()->assertSee('Parcelas')->assertSee('3 em atraso');
    }

    public function test_entrada_no_cadastro_lanca_recebimento_e_parcelas_dividem_o_saldo(): void
    {
        $projeto = $this->criar([
            'entrada_valor' => '1.000,00',
            'entrada_forma_pagamento' => 'pix',
            'entrada_data' => '2026-11-24',
        ]);

        $recebimento = $projeto->recebimentos()->sole();
        $this->assertSame('1000.00', $recebimento->valor);
        $this->assertSame('Entrada', $recebimento->observacoes);
        $this->assertSame('pix', $recebimento->forma_pagamento);
        $this->assertSame('2026-11-24', $recebimento->data_recebimento->toDateString());

        $this->assertSame(['3000.00', '3000.00', '3000.00'], $projeto->parcelas()->pluck('valor')->all());
        $this->assertSame(3000.0, $projeto->valorParcela());
    }

    public function test_entrada_a_vista(): void
    {
        $projeto = $this->criar([
            'condicao_pagamento' => 'a_vista',
            'entrada_valor' => '2.500,00',
            'entrada_forma_pagamento' => 'dinheiro',
            'entrada_data' => '2026-11-24',
        ]);

        $this->assertSame(0, $projeto->parcelas()->count());
        $this->assertSame('2500.00', $projeto->recebimentos()->sole()->valor);
    }

    public function test_sem_entrada_nao_lanca_recebimento(): void
    {
        $projeto = $this->criar(['entrada_valor' => '', 'entrada_forma_pagamento' => 'pix', 'entrada_data' => '2026-11-24']);

        $this->assertSame(0, $projeto->recebimentos()->count());
    }

    public function test_entrada_invalida(): void
    {
        $this->post('/projetos', $this->dados(['entrada_valor' => '20.000,00', 'entrada_forma_pagamento' => 'pix', 'entrada_data' => '2026-11-24']))
            ->assertSessionHasErrors('entrada_valor');
        $this->post('/projetos', $this->dados(['entrada_valor' => '10.000,00', 'entrada_forma_pagamento' => 'pix', 'entrada_data' => '2026-11-24']))
            ->assertSessionHasErrors('entrada_valor');
        $this->post('/projetos', $this->dados(['entrada_valor' => '500,00']))
            ->assertSessionHasErrors(['entrada_forma_pagamento', 'entrada_data']);

        $this->assertSame(0, Projeto::count());
    }

    public function test_home_mostra_previsao_de_parcelas_do_mes_por_projeto(): void
    {
        // 4x de 2.000 de janeiro a abril/2027
        $this->criar(['nome' => 'Cozinha A', 'valor_final' => '8.000,00', 'numero_parcelas' => 4, 'primeiro_vencimento' => '2027-01-10']);
        $this->criar(['nome' => 'Quarto B', 'valor_final' => '3.000,00', 'numero_parcelas' => 2, 'primeiro_vencimento' => '2027-01-20']);
        $this->criar(['nome' => 'Orcamento C', 'status' => 'orcamento', 'primeiro_vencimento' => '2027-01-15']);
        $this->criar(['nome' => 'Cancelado D', 'status' => 'cancelado', 'primeiro_vencimento' => '2027-01-15']);

        foreach (['2027-01', '2027-02'] as $mes) {
            $previsao = $this->get("/home?mes={$mes}")->assertOk()->assertSee('Cozinha A')->viewData('previsao');
            $this->assertEquals(3500, $previsao['previsto']);
            $this->assertEquals(3500, $previsao['a_receber']);
            $this->assertEquals(0, $previsao['recebido']);
            $this->assertSame(['Cozinha A', 'Quarto B'], array_column($previsao['projetos'], 'nome'));
        }

        foreach (['2027-03', '2027-04'] as $mes) {
            $previsao = $this->get("/home?mes={$mes}")->viewData('previsao');
            $this->assertEquals(2000, $previsao['previsto']);
            $this->assertSame(['Cozinha A'], array_column($previsao['projetos'], 'nome'));
        }

        $this->assertSame([], $this->get('/home?mes=2027-05')->viewData('previsao')['projetos']);
    }

    public function test_previsao_separa_recebido_atrasado_e_a_receber(): void
    {
        // Hoje é 24/11/2026: parcelas de 05/11 e 30/11
        $projeto = $this->criar(['valor_final' => '3.000,00', 'numero_parcelas' => 3, 'primeiro_vencimento' => '2026-10-05']);
        $outro = $this->criar(['nome' => 'Sala', 'valor_final' => '1.000,00', 'numero_parcelas' => 2, 'primeiro_vencimento' => '2026-11-30']);

        $paga = $projeto->parcelas()->where('numero', 2)->first(); // vence 05/11
        $this->post("/parcelas/{$paga->id}/receber", ['data_recebimento' => '2026-11-05', 'forma_pagamento' => 'pix']);
        $projeto->parcelas()->where('numero', 1)->first()->update(['vencimento' => '2026-11-01']); // atrasada

        $previsao = $this->get('/home?mes=2026-11')->viewData('previsao');
        $this->assertEquals(2500, $previsao['previsto']);
        $this->assertEquals(1000, $previsao['recebido']);
        $this->assertEquals(1500, $previsao['a_receber']);
        $this->assertEquals(1000, $previsao['atrasado']);
        $this->assertSame(3, $previsao['qtd_parcelas']);
        $this->assertEquals(2000, $previsao['projetos'][0]['previsto']);
        $this->assertEquals(1000, $previsao['projetos'][0]['a_receber']);
        $this->assertSame($outro->id, $previsao['projetos'][1]['id']);
    }
}
