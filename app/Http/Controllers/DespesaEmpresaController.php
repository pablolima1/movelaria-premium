<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesMes;
use App\Http\Requests\DespesaEmpresa\DespesaMensalRequest;
use App\Http\Requests\DespesaEmpresa\EncerrarDespesaFixaRequest;
use App\Http\Requests\DespesaEmpresa\StoreDespesaFixaRequest;
use App\Http\Requests\DespesaEmpresa\UpdateDespesaFixaRequest;
use App\Models\DespesaFixa;
use App\Models\DespesaMensal;
use App\Services\DespesaEmpresaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DespesaEmpresaController extends Controller
{
    use ResolvesMes;

    public function __construct(private readonly DespesaEmpresaService $service)
    {
    }

    public function index(Request $request): View
    {
        $mes = $this->resolveMes($request->string('mes')->toString());

        return view('pages.despesas-empresa.index', ['mes' => $mes] + $this->service->doMes($mes));
    }

    public function storeFixa(StoreDespesaFixaRequest $request): RedirectResponse
    {
        $this->service->criarFixa($request->validated());

        return $this->voltar($request, 'Despesa fixa cadastrada. Ela será descontada todo mês até ser alterada ou encerrada.');
    }

    public function updateFixa(UpdateDespesaFixaRequest $request, DespesaFixa $despesaFixa): RedirectResponse
    {
        $this->service->alterarFixa($despesaFixa, $request->validated());

        return $this->voltar($request, 'Despesa fixa alterada. Os meses anteriores mantêm o valor antigo.');
    }

    public function encerrarFixa(EncerrarDespesaFixaRequest $request, DespesaFixa $despesaFixa): RedirectResponse
    {
        $this->service->encerrarFixa($despesaFixa, $request->validated('ultimo_mes'));

        return $this->voltar($request, 'Despesa fixa encerrada.');
    }

    public function destroyFixa(Request $request, DespesaFixa $despesaFixa): RedirectResponse
    {
        $this->service->excluirFixa($despesaFixa);

        return $this->voltar($request, 'Despesa fixa excluída.');
    }

    public function storeMensal(DespesaMensalRequest $request): RedirectResponse
    {
        $this->service->criarMensal($request->validated());

        return $this->voltar($request, 'Despesa do mês lançada.');
    }

    public function updateMensal(DespesaMensalRequest $request, DespesaMensal $despesaMensal): RedirectResponse
    {
        $this->service->atualizarMensal($despesaMensal, $request->validated());

        return $this->voltar($request, 'Despesa do mês atualizada.');
    }

    public function destroyMensal(Request $request, DespesaMensal $despesaMensal): RedirectResponse
    {
        $this->service->excluirMensal($despesaMensal);

        return $this->voltar($request, 'Despesa do mês excluída.');
    }

    /** Volta para o mês que estava sendo visto (campo oculto _mes). */
    private function voltar(Request $request, string $mensagem): RedirectResponse
    {
        $mes = $this->resolveMes($request->string('_mes')->toString());

        return redirect()
            ->route('despesas-empresa.index', ['mes' => $mes->format('Y-m')])
            ->with('success', $mensagem);
    }
}
