<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'PendingCredit',
    required: ['id', 'name', 'identification', 'credits', 'weight'],
    properties: [
        new OA\Property(property: 'id', description: 'Id do usuário (use em `id_user` no resgate)', type: 'integer', example: 7),
        new OA\Property(property: 'name', type: 'string', example: 'MARIA DA SILVA'),
        new OA\Property(property: 'identification', description: 'CPF, somente dígitos', type: 'string', example: '52998224725'),
        new OA\Property(property: 'credits', type: 'integer', example: 1200),
        new OA\Property(property: 'weight', description: 'Peso em gramas', type: 'integer', example: 850),
    ],
)]
final class PendingCredit {}
