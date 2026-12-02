<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * The health check is a route closure, so its operation is declared here.
 */
#[OA\Get(
    path: '/api',
    operationId: 'healthCheck',
    summary: 'Verificar se a API está no ar',
    security: [],
    tags: ['Status'],
    responses: [
        new OA\Response(response: 200, description: 'API disponível', content: new OA\JsonContent(
            properties: [new OA\Property(property: 'status', type: 'string', example: 'ok')],
        )),
    ],
)]
final class HealthCheck {}
