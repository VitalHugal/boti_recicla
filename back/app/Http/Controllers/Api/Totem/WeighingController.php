<?php

namespace App\Http\Controllers\Api\Totem;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmWeighingRequest;
use App\Http\Requests\FinishInteractionRequest;
use App\Http\Requests\RecordResultsRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\ParticipationService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class WeighingController extends Controller
{
    public function __construct(private readonly ParticipationService $participations) {}

    #[OA\Get(
        path: '/api/check-queue',
        operationId: 'totemQueue',
        description: 'Contrato legado do totem: `success: false` significa que a estação está livre. Use `data.in_progress` para decidir.',
        summary: 'Verificar se há pesagem em andamento',
        security: [['totemToken' => []]],
        tags: ['Totem'],
        responses: [
            new OA\Response(response: 200, description: 'Estado da fila', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'success', description: 'true quando há pesagem em andamento', type: 'boolean'),
                    new OA\Property(property: 'message', type: 'string'),
                    new OA\Property(property: 'data', properties: [
                        new OA\Property(property: 'in_progress', type: 'boolean'),
                        new OA\Property(property: 'id', description: 'Id do usuário pesando', type: 'integer'),
                        new OA\Property(property: 'name', type: 'string'),
                    ], type: 'object'),
                ],
                examples: [
                    new OA\Examples(example: 'busy', summary: 'Pesagem em andamento', value: ['success' => true, 'message' => 'Pesagem em andamento.', 'data' => ['in_progress' => true, 'id' => 7, 'name' => 'MARIA DA SILVA']]),
                    new OA\Examples(example: 'free', summary: 'Estação livre', value: ['success' => false, 'message' => 'Disponível para iniciar pesagem.', 'data' => ['in_progress' => false]]),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
        ],
    )]
    public function queue(): JsonResponse
    {
        $current = $this->participations->current();

        // The totem reads `success: false` as "queue is free"; keep that contract.
        if ($current === null) {
            return ApiResponse::error('Disponível para iniciar pesagem.', Response::HTTP_OK, ['in_progress' => false]);
        }

        return ApiResponse::success('Pesagem em andamento.', [
            'in_progress' => true,
            'id' => $current->fk_user_id,
            'name' => $current->user->name,
        ]);
    }

    #[OA\Get(
        path: '/api/check-finish-weight/{user}',
        operationId: 'totemWeighingStatus',
        summary: 'Estado da pesagem do usuário',
        security: [['totemToken' => []]],
        tags: ['Totem'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/UserId')],
        responses: [
            new OA\Response(response: 200, description: '`data`: false = pesando, true = pesagem finalizada, null = nada a reportar', content: new OA\JsonContent(
                ref: '#/components/schemas/ApiSuccess',
                example: ['success' => true, 'message' => 'Dados recuperados com sucesso.', 'data' => true],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function status(User $user): JsonResponse
    {
        return ApiResponse::success(
            'Dados recuperados com sucesso.',
            $this->participations->forUser($user)->weighingStatus(),
        );
    }

    #[OA\Post(
        path: '/api/confirmation-weighing/{user}',
        operationId: 'totemConfirmWeighing',
        summary: 'Confirmar o início da pesagem',
        security: [['totemToken' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['confirmation'],
            properties: [new OA\Property(property: 'confirmation', description: 'Deve ser verdadeiro (aceita true, 1 ou "1")', type: 'boolean', example: true)],
        )),
        tags: ['Totem'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/UserId')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso', content: new OA\JsonContent(ref: '#/components/schemas/ApiSuccess', example: ['success' => true, 'message' => 'Pesagem confirmada.', 'data' => null])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, ref: '#/components/responses/Conflict'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
        ],
    )]
    public function confirm(ConfirmWeighingRequest $request, User $user): JsonResponse
    {
        $this->participations->confirm($user);

        return ApiResponse::success('Pesagem confirmada.');
    }

    #[OA\Post(
        path: '/api/send-results/{user}',
        operationId: 'totemSendResults',
        description: 'Só é aceito depois que o app finalizou a pesagem. Participações com peso a partir de `MIN_WEIGHT_FOR_REDEMPTION` (700 g por padrão) ficam elegíveis para resgate.',
        summary: 'Enviar peso e créditos',
        security: [['totemToken' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['credits', 'weight'],
            properties: [
                new OA\Property(property: 'credits', type: 'integer', minimum: 0, example: 1200),
                new OA\Property(property: 'weight', description: 'Peso em gramas', type: 'integer', minimum: 0, example: 850),
            ],
        )),
        tags: ['Totem'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/UserId')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso', content: new OA\JsonContent(ref: '#/components/schemas/ApiSuccess', example: ['success' => true, 'message' => 'Dados registrados com sucesso.', 'data' => null])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, description: 'Pesagem não finalizada ou participação encerrada', content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['success' => false, 'message' => 'A pesagem ainda não foi finalizada.'])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
        ],
    )]
    public function results(RecordResultsRequest $request, User $user): JsonResponse
    {
        $this->participations->recordResults($user, $request->integer('credits'), $request->integer('weight'));

        return ApiResponse::success('Dados registrados com sucesso.');
    }

    #[OA\Post(
        path: '/api/finish-interaction/{user}',
        operationId: 'totemFinishInteraction',
        summary: 'Encerrar a interação do usuário',
        security: [['totemToken' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['finished_interaction'],
            properties: [new OA\Property(property: 'finished_interaction', description: 'Deve ser verdadeiro (aceita true, 1 ou "1")', type: 'boolean', example: true)],
        )),
        tags: ['Totem'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/UserId')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso', content: new OA\JsonContent(ref: '#/components/schemas/ApiSuccess', example: ['success' => true, 'message' => 'Dados registrados com sucesso.', 'data' => null])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
            new OA\Response(response: 409, ref: '#/components/responses/Conflict'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
        ],
    )]
    public function finishInteraction(FinishInteractionRequest $request, User $user): JsonResponse
    {
        $this->participations->finishInteraction($user);

        return ApiResponse::success('Dados registrados com sucesso.');
    }

    #[OA\Post(
        path: '/api/finish-all/{user}',
        operationId: 'totemTimeout',
        description: 'Fecha todas as etapas da participação, revoga os tokens do usuário e o desativa.',
        summary: 'Encerrar por tempo esgotado',
        security: [['totemToken' => []]],
        tags: ['Totem'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/UserId')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso', content: new OA\JsonContent(ref: '#/components/schemas/ApiSuccess', example: ['success' => true, 'message' => 'Participação finalizada com sucesso.', 'data' => null])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
    public function timeout(User $user): JsonResponse
    {
        $this->participations->timeout($user);

        return ApiResponse::success('Participação finalizada com sucesso.');
    }
}
