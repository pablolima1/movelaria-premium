<?php

namespace App\Http\Controllers;

use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function create(): View
    {
        return view('pages.usuarios.create', [
            'usuarios' => User::query()->orderBy('name')->get(['id', 'name', 'email', 'is_admin', 'created_at']),
        ]);
    }

    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        $dados = $request->validated();

        $usuario = new User([
            'name' => $dados['name'],
            'email' => $dados['email'],
            'password' => $dados['password'],
        ]);
        $usuario->forceFill(['is_admin' => (bool) ($dados['is_admin'] ?? false)])->save();

        return redirect()
            ->route('usuarios.create')
            ->with('success', "Usuário {$usuario->name} criado com sucesso.");
    }
}
