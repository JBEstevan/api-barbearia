<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AgendamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cliente_nome' => ['required', 'string', 'max:120'],
            'cliente_telefone' => ['required', 'string', 'regex:/^\(\d{2}\) \d{4,5}-\d{4}$/'],
            'barbeiro_id' => ['required', 'integer', 'exists:barbeiros,id'],
            'servico_id' => ['required', 'integer', 'exists:servicos,id'],
            'data_hora' => ['required', 'date_format:Y-m-d H:i:s'],
            'observacoes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'cliente_nome.required' => 'O nome do cliente é obrigatório.',
            'cliente_nome.max' => 'O nome do cliente deve ter no máximo 120 caracteres.',
            'cliente_telefone.required' => 'O telefone do cliente é obrigatório.',
            'cliente_telefone.regex' => 'Informe o telefone no formato (42) 99999-9999.',
            'barbeiro_id.required' => 'O barbeiro é obrigatório.',
            'barbeiro_id.exists' => 'O barbeiro informado não existe.',
            'servico_id.required' => 'O serviço é obrigatório.',
            'servico_id.exists' => 'O serviço informado não existe.',
            'data_hora.required' => 'A data e horário do agendamento são obrigatórios.',
            'data_hora.date_format' => 'Use o formato de data e hora YYYY-MM-DD HH:MM:SS (ex: 2026-12-20 14:30:00).',
            'observacoes.max' => 'As observações devem ter no máximo 255 caracteres.',
        ];
    }
}
