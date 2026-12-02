<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ApiError',
    required: ['success', 'message'],
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: false),
        new OA\Property(property: 'message', type: 'string', example: 'Participação em andamento.'),
        new OA\Property(property: 'data', type: 'object', nullable: true, example: ['idParticipation' => 12]),
    ],
)]
final class ApiError {}
