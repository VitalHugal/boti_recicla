<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RedeemProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id_user' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'id_product' => ['required', 'integer', Rule::exists('products', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'id_user.required' => 'O campo id_user é obrigatório.',
            'id_user.exists' => 'Nenhum usuário encontrado para o id informado.',
            'id_product.required' => 'O campo id_product é obrigatório.',
            'id_product.exists' => 'Nenhum produto encontrado para o id informado.',
        ];
    }
}
