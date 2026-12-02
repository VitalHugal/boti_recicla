<?php

namespace App\Http\Controllers\Api\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\RedeemProductRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use App\Models\User;
use App\Services\RedemptionService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class RedemptionController extends Controller
{
    #[OA\Post(
        path: '/api/redeem',
        operationId: 'partnerRedeem',
        description: 'Operação atômica: confere peso mínimo, saldo de créditos e estoque com as linhas travadas. Cada participação resgata um único produto.',
        summary: 'Resgatar um produto',
        security: [['partnerToken' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['id_user', 'id_product'],
            properties: [
                new OA\Property(property: 'id_user', type: 'integer', example: 7),
                new OA\Property(property: 'id_product', type: 'integer', example: 1),
            ],
        )),
        tags: ['Parceiros'],
        responses: [
            new OA\Response(response: 201, description: 'Produto resgatado', content: new OA\JsonContent(
                example: ['success' => true, 'message' => 'Produto resgatado com sucesso.', 'data' => ['id_redemption' => 3]],
                allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiSuccess'),
                    new OA\Schema(properties: [new OA\Property(property: 'data', properties: [new OA\Property(property: 'id_redemption', type: 'integer')], type: 'object')]),
                ],
            )),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 404, description: 'Nenhuma participação elegível', content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['success' => false, 'message' => 'Nenhuma participação elegível encontrada para o id informado. Por favor, verifique.'])),
            new OA\Response(response: 409, description: 'Já resgatou ou produto sem estoque', content: new OA\JsonContent(ref: '#/components/schemas/ApiError', examples: [
                new OA\Examples(example: 'alreadyRedeemed', summary: 'Já resgatou', value: ['success' => false, 'message' => 'Usuário já resgatou um produto.']),
                new OA\Examples(example: 'outOfStock', summary: 'Sem estoque', value: ['success' => false, 'message' => 'Produto indisponível.']),
            ])),
            new OA\Response(response: 422, description: 'Créditos insuficientes ou dados inválidos', content: new OA\JsonContent(examples: [
                new OA\Examples(example: 'insufficientCredits', summary: 'Créditos insuficientes', value: ['success' => false, 'message' => 'Créditos insuficientes para este produto.']),
                new OA\Examples(example: 'validation', summary: 'Validação', value: ['success' => false, 'message' => 'Nenhum produto encontrado para o id informado.', 'errors' => ['id_product' => ['Nenhum produto encontrado para o id informado.']]]),
            ])),
        ],
    )]
    public function __invoke(RedeemProductRequest $request, RedemptionService $redemptions): JsonResponse
    {
        $redemption = $redemptions->redeem(
            User::findOrFail($request->integer('id_user')),
            Product::findOrFail($request->integer('id_product')),
        );

        return ApiResponse::success('Produto resgatado com sucesso.', [
            'id_redemption' => $redemption->id,
        ], Response::HTTP_CREATED);
    }
}
