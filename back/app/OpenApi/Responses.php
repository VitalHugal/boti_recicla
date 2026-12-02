<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Error responses shared by the operations (`#/components/responses/*`).
 */
#[OA\Response(
    response: 'Unauthorized',
    description: 'Token ausente, inválido ou expirado',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['success' => false, 'message' => 'Unauthorized']),
)]
#[OA\Response(
    response: 'Forbidden',
    description: 'O token pertence a outro usuário',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['success' => false, 'message' => 'Forbidden']),
)]
#[OA\Response(
    response: 'NotFound',
    description: 'Usuário ou participação não encontrados',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['success' => false, 'message' => 'Recurso não encontrado para o id informado.']),
)]
#[OA\Response(
    response: 'Conflict',
    description: 'A requisição viola uma regra de negócio ou o estado atual da participação',
    content: new OA\JsonContent(ref: '#/components/schemas/ApiError'),
)]
#[OA\Response(
    response: 'ValidationFailed',
    description: 'Dados inválidos',
    content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'),
)]
#[OA\Response(
    response: 'TooManyRequests',
    description: 'Limite de requisições excedido',
    content: new OA\JsonContent(example: ['message' => 'Too Many Attempts.']),
)]
final class Responses {}
