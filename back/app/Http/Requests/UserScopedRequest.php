<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Mobile endpoints act on `{user}`; a user token may only act on its own record.
 */
abstract class UserScopedRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User && $this->user()?->is($target) === true;
    }
}
