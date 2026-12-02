<?php

namespace App\Http\Requests;

class FinishWeighingRequest extends UserScopedRequest
{
    public function rules(): array
    {
        return [
            'finished_weighing' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'finished_weighing.required' => 'O campo finalizou a pesagem é obrigatório.',
            'finished_weighing.accepted' => 'Válido apenas 1 para o campo finalizou a pesagem.',
        ];
    }
}
