<?php

namespace App\Http\Resources;

use App\Models\Participation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Participation */
class PendingCreditResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->fk_user_id,
            'name' => $this->user->name,
            'identification' => $this->user->cpf,
            'credits' => $this->credit,
            'weight' => $this->trash_weight,
        ];
    }
}
