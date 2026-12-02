<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FinishInteractionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'finished_interaction' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'finished_interaction.required' => 'O campo finalizar a interação é obrigatório.',
            'finished_interaction.accepted' => 'Válido apenas 1 para o campo finalizar a interação.',
        ];
    }
}
