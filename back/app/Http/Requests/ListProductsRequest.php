<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListProductsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'credits' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function credits(): ?int
    {
        return $this->filled('credits') ? $this->integer('credits') : null;
    }
}
