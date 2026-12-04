<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AgendamentoRequest;
use App\Models\Agendamento;
use App\Models\Barbeiro;
use App\Models\Servico;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgendamentoController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Agendamento::with(['barbeiro', 'servico'])->orderByDesc('data_hora');

        if ($request->filled('barbeiro_id')) {
            $query->where('barbeiro_id', (int)$request->query('barbeiro_id'));
        }

        if ($request->filled('data')) {
            $query->whereDate('data_hora', $request->query('data'));
        }

        return $this->successResponse($query->get(), 'Lista de agendamentos.');
    }

    public function store(AgendamentoRequest $request): JsonResponse
    {
        $dados = $request->validated();

        if ($erro = $this->validarDisponibilidade($dados)) {
            return $erro;
        }

        $agendamento = Agendamento::create($dados);
        $agendamento->load(['barbeiro', 'servico']);

        return $this->successResponse($agendamento, 'Agendamento criado com sucesso.', 201);
    }

    public function show(Agendamento $agendamento): JsonResponse
    {
        $agendamento->load(['barbeiro', 'servico']);

        return $this->successResponse($agendamento, 'Detalhes do agendamento.');
    }

    public function update(AgendamentoRequest $request, Agendamento $agendamento): JsonResponse
    {
        $dados = $request->validated();

        if ($erro = $this->validarDisponibilidade($dados, $agendamento->id)) {
            return $erro;
        }

        $agendamento->update($dados);
        $agendamento->load(['barbeiro', 'servico']);

        return $this->successResponse($agendamento, 'Agendamento atualizado com sucesso.');
    }

    public function destroy(Agendamento $agendamento): JsonResponse
    {
        $agendamento->delete();

        return $this->successResponse(null, 'Agendamento removido com sucesso.');
    }

    /**
     * Garante barbeiro/serviço ativos e impede conflito de horário para o mesmo barbeiro.
     */
    private function validarDisponibilidade(array $dados, ?int $ignoreId = null): ?JsonResponse
    {
        $barbeiro = Barbeiro::find($dados['barbeiro_id']);
        if (!$barbeiro || !$barbeiro->ativo) {
            return $this->errorResponse('O barbeiro selecionado está inativo.', 422, [
                'barbeiro_id' => ['Selecione um barbeiro ativo.'],
            ]);
        }

        $servico = Servico::find($dados['servico_id']);
        if (!$servico || !$servico->status) {
            return $this->errorResponse('O serviço selecionado está inativo.', 422, [
                'servico_id' => ['Selecione um serviço ativo.'],
            ]);
        }

        $conflitoQuery = Agendamento::where('barbeiro_id', $dados['barbeiro_id'])
            ->where('data_hora', $dados['data_hora']);

        if ($ignoreId !== null) {
            $conflitoQuery->where('id', '!=', $ignoreId);
        }

        if ($conflitoQuery->exists()) {
            return $this->errorResponse(
                'Este barbeiro já possui um agendamento marcado para este horário.',
                409,
                ['data_hora' => ['Horário indisponível para o barbeiro selecionado.']]
            );
        }

        return null;
    }
}
