<?php

namespace Tests\Feature;

use App\Enums\RepasseJuros;
use App\Models\Maquininha;
use App\Models\User;
use App\Services\MaquininhaService;
use Database\Seeders\MaquininhaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaquininhaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function payload(array $override = []): array
    {
        return array_replace_recursive([
            'nome' => 'InfinitePay',
            'ativa' => '1',
            'bandeiras' => [
                ['id' => '', 'nome' => 'Visa / Mastercard', 'taxas' => ['0,79', '2,79', '4,08', '', '', '', '', '', '', '', '', '', '9,56']],
                ['id' => '', 'nome' => 'Elo e outras', 'taxas' => ['1,98', '4,56']],
            ],
        ], $override);
    }

    public function test_seeder_cadastra_infinitepay_com_todas_as_taxas(): void
    {
        $this->seed(MaquininhaSeeder::class);

        $maquininha = Maquininha::with('bandeiras.taxas')->sole();
        $this->assertSame('InfinitePay', $maquininha->nome);
        $this->assertCount(2, $maquininha->bandeiras);

        [$visa, $elo] = $maquininha->bandeiras->all();
        $this->assertSame(0.79, $visa->percentualPara(0));
        $this->assertSame(9.56, $visa->percentualPara(12));
        $this->assertSame(1.98, $elo->percentualPara(0));
        $this->assertSame(6.50, $elo->percentualPara(3));
        $this->assertSame(11.33, $elo->percentualPara(12));
        $this->assertCount(13, $elo->taxas);
    }

    public function test_listagem_e_formularios_carregam(): void
    {
        $this->seed(MaquininhaSeeder::class);
        $maquininha = Maquininha::sole();

        $this->get('/maquininhas')->assertOk()->assertSee('InfinitePay')->assertSee('11,33%')->assertSee('Débito');
        $this->get('/maquininhas/create')->assertOk()->assertSee('Visa / Mastercard');
        $this->get("/maquininhas/{$maquininha->id}/edit")->assertOk()->assertSee('Elo e outras');
    }

    public function test_cadastra_maquininha_com_taxas_mascaradas_e_ignora_campos_vazios(): void
    {
        $this->post('/maquininhas', $this->payload())
            ->assertRedirect(route('maquininhas.index'))
            ->assertSessionHas('success');

        $visa = Maquininha::sole()->bandeiras->first();
        $this->assertSame([0, 1, 2, 12], $visa->taxas->pluck('parcelas')->all());
        $this->assertSame(4.08, $visa->percentualPara(2));
        $this->assertNull($visa->percentualPara(5));
    }

    public function test_edita_taxas_mantendo_ids_e_remove_grupo_excluido(): void
    {
        $this->seed(MaquininhaSeeder::class);
        $maquininha = Maquininha::with('bandeiras')->sole();
        [$visa, $elo] = $maquininha->bandeiras->all();

        $this->put("/maquininhas/{$maquininha->id}", [
            'nome' => 'InfinitePay Smart',
            'ativa' => '0',
            'bandeiras' => [
                ['id' => $visa->id, 'nome' => 'Visa / Master', 'taxas' => ['0,89', '2,99']],
            ],
        ])->assertRedirect(route('maquininhas.index'));

        $maquininha->refresh()->load('bandeiras.taxas');
        $this->assertSame('InfinitePay Smart', $maquininha->nome);
        $this->assertFalse($maquininha->ativa);
        $this->assertSame([$visa->id], $maquininha->bandeiras->pluck('id')->all());
        $this->assertSame('Visa / Master', $maquininha->bandeiras->first()->nome);
        $this->assertSame(0.89, $maquininha->bandeiras->first()->percentualPara(0));
        $this->assertCount(2, $maquininha->bandeiras->first()->taxas);
        $this->assertDatabaseMissing('maquininha_bandeiras', ['id' => $elo->id]);
        $this->assertDatabaseMissing('maquininha_taxas', ['maquininha_bandeira_id' => $elo->id]);
    }

    public function test_nao_aceita_bandeira_de_outra_maquininha(): void
    {
        $this->seed(MaquininhaSeeder::class);
        $outra = Maquininha::sole();
        $bandeiraAlheia = $outra->bandeiras()->first();

        $this->post('/maquininhas', $this->payload([
            'nome' => 'Stone',
            'bandeiras' => [['id' => $bandeiraAlheia->id]],
        ]))->assertRedirect();

        $this->assertSame('Visa / Mastercard', $bandeiraAlheia->fresh()->nome);
        $this->assertSame($outra->id, $bandeiraAlheia->fresh()->maquininha_id);
        $this->assertCount(2, Maquininha::where('nome', 'Stone')->sole()->bandeiras);
    }

    public function test_valida_campos_obrigatorios_e_limites(): void
    {
        $this->from('/maquininhas/create')->post('/maquininhas', [
            '_form' => 'maquininha',
            'nome' => '',
            'ativa' => '1',
            'bandeiras' => [
                ['nome' => 'Visa', 'taxas' => []],
                ['nome' => 'visa', 'taxas' => ['150,00']],
            ],
        ])->assertRedirect('/maquininhas/create')
            ->assertSessionHasErrors(['nome', 'bandeiras.0.taxas', 'bandeiras.1.nome', 'bandeiras.1.taxas.0']);

        $this->post('/maquininhas', ['nome' => 'X', 'ativa' => '1', 'bandeiras' => []])
            ->assertSessionHasErrors('bandeiras');

        $this->assertSame(0, Maquininha::count());
    }

    public function test_exclui_maquininha_e_taxas_em_cascata(): void
    {
        $this->seed(MaquininhaSeeder::class);
        $maquininha = Maquininha::sole();

        $this->delete("/maquininhas/{$maquininha->id}")->assertRedirect(route('maquininhas.index'));

        $this->assertSame(0, Maquininha::count());
        $this->assertDatabaseCount('maquininha_taxas', 0);
    }

    public function test_simulacao_de_repasse(): void
    {
        $comprador = MaquininhaService::simular(1000, 9.56, RepasseJuros::Comprador);
        $this->assertSame(1105.71, $comprador['valor_cobrado']);
        $this->assertSame(1000.0, $comprador['valor_liquido']);

        $empresa = MaquininhaService::simular(1000, 9.56, RepasseJuros::Empresa);
        $this->assertSame(1000.0, $empresa['valor_cobrado']);
        $this->assertSame(95.6, $empresa['taxa_valor']);
        $this->assertSame(904.4, $empresa['valor_liquido']);
    }
}
