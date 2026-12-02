<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Responses\ApiResponse;
use App\Services\UserRegistrationService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class RegisterController extends Controller
{
    #[OA\Post(
        path: '/api/register',
        operationId: 'register',
        description: 'Cria o usuário com dados pessoais criptografados e devolve o token do app mobile, válido por 24 horas (`SANCTUM_EXPIRATION`, em minutos). Limitado a 10 requisições por minuto por IP.',
        summary: 'Cadastrar usuário',
        security: [],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name', 'email', 'cpf'],
            properties: [
                new OA\Property(property: 'name', type: 'string', maxLength: 255, minLength: 2, example: 'Maria da Silva'),
                new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'maria@example.com'),
                new OA\Property(property: 'cpf', description: 'CPF válido; pontuação é removida', type: 'string', example: '52998224725'),
                new OA\Property(property: 'notify', description: 'Aceita receber notificações', type: 'boolean', nullable: true, example: true),
            ],
        )),
        tags: ['Cadastro'],
        responses: [
            new OA\Response(response: 201, description: 'Usuário criado', content: new OA\JsonContent(
                example: ['success' => true, 'message' => 'Registrado com sucesso.', 'data' => ['id_user_register' => 7, 'token' => 'kIxG496j3BFF3AQ3O2LUDvIezCZyXb6NRLlhZWzrcc167c3d', 'expires_at' => '2026-12-03T10:15:00-03:00']],
                allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiSuccess'),
                    new OA\Schema(properties: [new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'id_user_register', type: 'integer'),
                        new OA\Property(property: 'token', description: 'Bearer token para as rotas mobile', type: 'string'),
                        new OA\Property(property: 'expires_at', description: 'Momento em que o token deixa de valer', type: 'string', format: 'date-time'),
                    ], type: 'object')]),
                ],
            )),
            new OA\Response(response: 409, description: 'CPF já registrado', content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['success' => false, 'message' => 'CPF já registrado. Por favor, verifique.'])),
            new OA\Response(response: 422, description: 'Dados inválidos ou nome ofensivo', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function __invoke(RegisterUserRequest $request, UserRegistrationService $registration): JsonResponse
    {
        ['user' => $user, 'token' => $token, 'expires_at' => $expiresAt] = $registration->register($request->validated());

        return ApiResponse::success('Registrado com sucesso.', [
            'id_user_register' => $user->id,
            'token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
        ], Response::HTTP_CREATED);
    }
}
