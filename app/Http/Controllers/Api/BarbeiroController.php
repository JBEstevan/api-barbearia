<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BarbeiroRequest;
use App\Models\Barbeiro;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BarbeiroController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Barbeiro::class);

        $query = Barbeiro::query()->orderBy('nome');

        if ($request->has('ativo')) {
            $query->where('ativo', filter_var($request->query('ativo'), FILTER_VALIDATE_BOOLEAN));
        }

        return $this->successResponse($query->get(), 'Lista de barbeiros.');
    }

    public function store(BarbeiroRequest $request): JsonResponse
    {
        $dados = $request->validated();
        $dados['ativo'] = $dados['ativo'] ?? true;

        $barbeiro = Barbeiro::create($dados);

        return $this->successResponse($barbeiro, 'Barbeiro cadastrado com sucesso.', 201);
    }

    public function show(Barbeiro $barbeiro): JsonResponse
    {
        Gate::authorize('view', $barbeiro);

        $barbeiro->load('agendamentos.servico');

        return $this->successResponse($barbeiro, 'Detalhes do barbeiro.');
    }

    public function update(BarbeiroRequest $request, Barbeiro $barbeiro): JsonResponse
    {
        $barbeiro->update($request->validated());

        return $this->successResponse($barbeiro->fresh(), 'Barbeiro atualizado com sucesso.');
    }

    public function destroy(Barbeiro $barbeiro): JsonResponse
    {
        Gate::authorize('delete', $barbeiro);

        $barbeiro->delete();

        return $this->successResponse(null, 'Barbeiro removido com sucesso.');
    }
}
