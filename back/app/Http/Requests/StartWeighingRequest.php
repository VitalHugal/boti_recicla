<?php

namespace App\Http\Requests;

class StartWeighingRequest extends UserScopedRequest
{
    public function rules(): array
    {
        return [
            'started_weighing' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'started_weighing.required' => 'O campo começou a pesagem é obrigatório.',
            'started_weighing.accepted' => 'Válido apenas 1 para o campo começou a pesagem.',
        ];
    }
}
