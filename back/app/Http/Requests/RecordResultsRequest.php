<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordResultsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'credits' => ['required', 'integer', 'min:0'],
            'weight' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'credits.required' => 'O campo crédito é obrigatório.',
            'credits.integer' => 'Válido apenas valores numéricos para o campo crédito.',
            'credits.min' => 'O campo crédito não pode ser negativo.',
            'weight.required' => 'O campo peso do lixo é obrigatório.',
            'weight.integer' => 'Válido apenas valores numéricos para o campo peso.',
            'weight.min' => 'O campo peso não pode ser negativo.',
        ];
    }
}
