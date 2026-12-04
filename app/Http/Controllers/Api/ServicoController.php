<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServicoRequest;
use App\Models\Servico;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ServicoController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Servico::class);

        $query = Servico::query()->orderBy('nome');

        if ($request->has('status')) {
            $query->where('status', filter_var($request->query('status'), FILTER_VALIDATE_BOOLEAN));
        }

        return $this->successResponse($query->get(), 'Lista de serviços.');
    }

    public function store(ServicoRequest $request): JsonResponse
    {
        $dados = $request->validated();
        $dados['status'] = $dados['status'] ?? true;

        $servico = Servico::create($dados);

        return $this->successResponse($servico, 'Serviço cadastrado com sucesso.', 201);
    }

    public function show(Servico $servico): JsonResponse
    {
        Gate::authorize('view', $servico);

        return $this->successResponse($servico, 'Detalhes do serviço.');
    }

    public function update(ServicoRequest $request, Servico $servico): JsonResponse
    {
        $servico->update($request->validated());

        return $this->successResponse($servico->fresh(), 'Serviço atualizado com sucesso.');
    }

    public function destroy(Servico $servico): JsonResponse
    {
        Gate::authorize('delete', $servico);

        $servico->delete();

        return $this->successResponse(null, 'Serviço removido com sucesso.');
    }
}
