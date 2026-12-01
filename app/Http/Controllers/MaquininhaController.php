<?php

namespace App\Http\Controllers;

use App\Http\Requests\Maquininha\StoreMaquininhaRequest;
use App\Http\Requests\Maquininha\UpdateMaquininhaRequest;
use App\Models\Maquininha;
use App\Services\MaquininhaService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MaquininhaController extends Controller
{
    public function __construct(private readonly MaquininhaService $service)
    {
    }

    public function index(): View
    {
        return view('pages.maquininhas.index', [
            'maquininhas' => $this->service->list(),
        ]);
    }

    public function create(): View
    {
        return view('pages.maquininhas.form', [
            'maquininha' => null,
        ]);
    }

    public function store(StoreMaquininhaRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()
            ->route('maquininhas.index')
            ->with('success', 'Maquininha cadastrada com sucesso.');
    }

    public function edit(Maquininha $maquininha): View
    {
        return view('pages.maquininhas.form', [
            'maquininha' => $maquininha->load('bandeiras.taxas'),
        ]);
    }

    public function update(UpdateMaquininhaRequest $request, Maquininha $maquininha): RedirectResponse
    {
        $this->service->update($maquininha, $request->validated());

        return redirect()
            ->route('maquininhas.index')
            ->with('success', 'Taxas da maquininha atualizadas com sucesso.');
    }

    public function destroy(Maquininha $maquininha): RedirectResponse
    {
        try {
            $this->service->delete($maquininha);
        } catch (QueryException) {
            return redirect()
                ->route('maquininhas.index')
                ->with('error', 'Não foi possível excluir a maquininha pois ela possui vínculos no sistema. Desative-a em vez de excluir.');
        }

        return redirect()
            ->route('maquininhas.index')
            ->with('success', 'Maquininha excluída com sucesso.');
    }
}
