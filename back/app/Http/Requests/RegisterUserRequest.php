<?php

namespace App\Http\Requests;

use App\Rules\Cpf;
use App\Support\CpfHasher;
use Illuminate\Foundation\Http\FormRequest;

class RegisterUserRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'cpf' => ['required', 'digits:11', new Cpf],
            'notify' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'O campo nome é obrigatório.',
            'name.min' => 'O campo nome deve conter ao menos 2 caracteres.',
            'name.max' => 'O campo nome deve conter até 255 caracteres.',
            'email.required' => 'O campo E-mail é obrigatório.',
            'email.email' => 'E-mail informado não é válido. Por favor, verifique.',
            'email.max' => 'O campo E-mail deve conter até 255 caracteres.',
            'cpf.required' => 'O campo CPF é obrigatório.',
            'cpf.digits' => 'O campo CPF precisa ter 11 dígitos.',
            'notify.boolean' => 'O campo aceito receber notificações deve ser verdadeiro ou falso.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('cpf')) {
            $this->merge(['cpf' => CpfHasher::normalize((string) $this->input('cpf'))]);
        }

        if ($this->has('name')) {
            $this->merge(['name' => preg_replace('/\s+/', ' ', trim((string) $this->input('name')))]);
        }
    }
}
