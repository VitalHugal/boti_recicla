<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ApiSuccess',
    required: ['success', 'message'],
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Dados registrados com sucesso.'),
        new OA\Property(property: 'data', nullable: true, example: null),
    ],
)]
final class ApiSuccess {}
