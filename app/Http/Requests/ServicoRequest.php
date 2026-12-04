<?php

namespace App\Http\Requests;

use App\Models\Servico;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ServicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $servico = $this->route('servico');

        if ($servico instanceof Servico) {
            Gate::authorize('update', $servico);
        } else {
            Gate::authorize('create', Servico::class);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'preco' => ['required', 'numeric', 'min:0.01', 'max:9999.99'],
            'duracao' => ['required', 'integer', 'min:1', 'max:180'],
            'status' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do serviço é obrigatório.',
            'nome.max' => 'O nome do serviço deve ter no máximo 120 caracteres.',
            'preco.required' => 'O preço é obrigatório.',
            'preco.numeric' => 'O preço deve ser numérico.',
            'preco.min' => 'O preço deve ser maior que zero (mínimo 0.01).',
            'preco.max' => 'O preço máximo permitido é 9999.99.',
            'duracao.required' => 'A duração é obrigatória.',
            'duracao.integer' => 'A duração deve ser um número inteiro de minutos.',
            'duracao.min' => 'A duração mínima é de 1 minuto.',
            'duracao.max' => 'A duração máxima é de 180 minutos.',
            'status.boolean' => 'O campo status deve ser verdadeiro ou falso.',
        ];
    }
}
