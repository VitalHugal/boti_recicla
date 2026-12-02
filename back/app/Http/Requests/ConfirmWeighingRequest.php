<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmWeighingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirmation.required' => 'O campo confirmação é obrigatório.',
            'confirmation.accepted' => 'Válido apenas 1 para o campo confirmação.',
        ];
    }
}
