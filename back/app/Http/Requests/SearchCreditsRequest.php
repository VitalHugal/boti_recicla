<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchCreditsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function nameFilter(): ?string
    {
        return $this->filled('name') ? (string) $this->string('name')->trim() : null;
    }
}
