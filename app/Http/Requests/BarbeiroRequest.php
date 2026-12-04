<?php

namespace App\Http\Requests;

use App\Models\Barbeiro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BarbeiroRequest extends FormRequest
{
    public function authorize(): bool
    {
        $barbeiro = $this->route('barbeiro');

        if ($barbeiro instanceof Barbeiro) {
            Gate::authorize('update', $barbeiro);
        } else {
            Gate::authorize('create', Barbeiro::class);
        }

        return true;
    }

    public function rules(): array
    {
        $barbeiro = $this->route('barbeiro');
        $barbeiroId = is_object($barbeiro) ? $barbeiro->id : $barbeiro;

        return [
            'nome' => ['required', 'string', 'max:120'],
            'telefone' => ['required', 'string', 'regex:/^\(\d{2}\) \d{4,5}-\d{4}$/'],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:150',
                Rule::unique('barbeiros', 'email')->ignore($barbeiroId),
            ],
            'especialidade' => ['nullable', 'string', 'max:150'],
            'ativo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do barbeiro é obrigatório.',
            'nome.max' => 'O nome do barbeiro deve ter no máximo 120 caracteres.',
            'telefone.required' => 'O telefone é obrigatório.',
            'telefone.regex' => 'Informe o telefone no formato (42) 99999-9999.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Já existe um barbeiro cadastrado com este e-mail.',
            'especialidade.max' => 'A especialidade deve ter no máximo 150 caracteres.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }
}
