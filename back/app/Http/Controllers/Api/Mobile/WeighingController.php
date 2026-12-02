<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\FinishWeighingRequest;
use App\Http\Requests\StartWeighingRequest;
use App\Http\Requests\ViewResultsRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\ParticipationService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class WeighingController extends Controller
{
    public function __construct(private readonly ParticipationService $participations) {}

    #[OA\Post(
        path: '/api/start-weighing/{user}',
        operationId: 'mobileStartWeighing',
        description: 'Abre a participação do usuário. A estação pesa um usuário por vez, e cada usuário participa uma única vez.',
        summary: 'Iniciar pesagem',
        security: [['userToken' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['started_weighing'],
            properties: [new OA\Property(property: 'started_weighing', description: 'Deve ser verdadeiro (aceita true, 1 ou "1")', type: 'boolean', example: true)],
        )),
        tags: ['Mobile'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/UserId')],
        responses: [
            new OA\Response(response: 201, description: 'Pesagem iniciada', content: new OA\JsonContent(
                example: ['success' => true, 'message' => 'Pesagem iniciada com sucesso.', 'data' => ['id_participation' => 12, 'id_user_participation' => 7]],
                allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiSuccess'),
                    new OA\Schema(properties: [new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'id_participation', type: 'integer'),
                        new OA\Property(property: 'id_user_participation', type: 'integer'),
                    ], type: 'object')]),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Outra pesagem em andamento ou usuário já participou', content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['success' => false, 'message' => 'Participação em andamento.', 'data' => ['idParticipation' => 11]])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
            new OA\Response(response: 503, description: 'Estação ocupada processando outro início; tente novamente', content: new OA\JsonContent(ref: '#/components/schemas/ApiError')),
        ],
    )]
    public function start(StartWeighingRequest $request, User $user): JsonResponse
    {
        $participation = $this->participations->start($user);

        return ApiResponse::success('Pesagem iniciada com sucesso.', [
            'id_participation' => $participation->id,
            'id_user_participation' => $user->id,
        ], Response::HTTP_CREATED);
    }

    #[OA\Post(
        path: '/api/finish-weighing/{user}',
        operationId: 'mobileFinishWeighing',
        description: 'Só é permitido depois que o totem confirmou a pesagem.',
        summary: 'Finalizar pesagem',
        security: [['userToken' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['finished_weighing'],
            properties: [new OA\Property(property: 'finished_weighing', type: 'boolean', example: true)],
        )),
        tags: ['Mobile'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/UserId')],
        responses: [
            new OA\Response(response: 200, description: 'Pesagem finalizada', content: new OA\JsonContent(ref: '#/components/schemas/ApiSuccess', example: ['success' => true, 'message' => 'Pesagem finalizada com sucesso.', 'data' => null])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Pesagem não confirmada pelo totem ou já finalizada', content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['success' => false, 'message' => 'Não é possível finalizar a pesagem pois ainda não foi confirmada pelo totem.'])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
        ],
    )]
    public function finish(FinishWeighingRequest $request, User $user): JsonResponse
    {
        $this->participations->finishWeighing($user);

        return ApiResponse::success('Pesagem finalizada com sucesso.');
    }

    #[OA\Get(
        path: '/api/check-results/{user}',
        operationId: 'mobileResults',
        summary: 'Consultar resultado da participação',
        security: [['userToken' => []]],
        tags: ['Mobile'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/UserId')],
        responses: [
            new OA\Response(response: 200, description: 'Resultado da pesagem (créditos e peso ficam nulos até o totem enviar)', content: new OA\JsonContent(
                example: ['success' => true, 'message' => 'Dados recuperados com sucesso.', 'data' => ['name' => 'MARIA DA SILVA', 'credits' => 1200, 'weight' => 850]],
                allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiSuccess'),
                    new OA\Schema(properties: [new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'credits', type: 'integer', nullable: true),
                        new OA\Property(property: 'weight', description: 'Peso em gramas', type: 'integer', nullable: true),
                    ], type: 'object')]),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function results(ViewResultsRequest $request, User $user): JsonResponse
    {
        $participation = $this->participations->forUser($user);

        return ApiResponse::success('Dados recuperados com sucesso.', [
            'name' => $user->name,
            'credits' => $participation->credit,
            'weight' => $participation->trash_weight,
        ]);
    }
}
