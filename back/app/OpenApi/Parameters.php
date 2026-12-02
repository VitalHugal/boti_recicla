<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'UserId',
    name: 'user',
    description: 'Id do usuário',
    in: 'path',
    required: true,
    schema: new OA\Schema(type: 'integer', example: 7),
)]
final class Parameters {}
