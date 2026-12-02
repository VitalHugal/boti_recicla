<?php

namespace App\Http\Controllers\Api\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchCreditsRequest;
use App\Http\Resources\PendingCreditResource;
use App\Http\Responses\ApiResponse;
use App\Services\ParticipationService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class CreditController extends Controller
{
    #[OA\Get(
        path: '/api/check-credits',
        operationId: 'partnerPendingCredits',
        description: 'Participações finalizadas, com peso mínimo atingido e ainda sem resgate. O filtro por nome ignora maiúsculas e acentos.',
        summary: 'Listar créditos pendentes de resgate',
        security: [['partnerToken' => []]],
        tags: ['Parceiros'],
        parameters: [new OA\Parameter(name: 'name', description: 'Parte do nome do usuário', in: 'query', required: false, schema: new OA\Schema(type: 'string', maxLength: 255, example: 'maria'))],
        responses: [
            new OA\Response(response: 200, description: 'Créditos pendentes', content: new OA\JsonContent(allOf: [
                new OA\Schema(ref: '#/components/schemas/ApiSuccess'),
                new OA\Schema(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/PendingCredit'))]),
            ])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Nenhum resultado', content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['success' => false, 'message' => 'Nenhum resultado encontrado.'])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
        ],
    )]
    public function __invoke(SearchCreditsRequest $request, ParticipationService $participations): JsonResponse
    {
        $name = $request->nameFilter();
        $pending = $participations->awaitingRedemption($name);

        if ($pending->isEmpty()) {
            return ApiResponse::error(
                $name === null ? 'Nenhuma participação encontrada.' : 'Nenhum resultado encontrado.',
                Response::HTTP_NOT_FOUND,
            );
        }

        return ApiResponse::success('Dados recuperados com sucesso.', PendingCreditResource::collection($pending));
    }
}
