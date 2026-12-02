<?php

namespace App\OpenApi\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Product',
    required: ['id', 'name', 'credit', 'quantity'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'PERFUME BRISA VERDE'),
        new OA\Property(property: 'credit', description: 'Créditos necessários para o resgate', type: 'integer', example: 224),
        new OA\Property(property: 'quantity', description: 'Unidades disponíveis em estoque', type: 'integer', example: 100),
    ],
)]
final class Product {}
