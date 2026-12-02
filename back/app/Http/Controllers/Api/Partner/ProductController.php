<?php

namespace App\Http\Controllers\Api\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListProductsRequest;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    #[OA\Get(
        path: '/api/get-all-products',
        operationId: 'partnerProducts',
        description: 'Ordenado por créditos, do maior para o menor. Com `credits`, retorna apenas produtos que cabem no saldo e têm estoque.',
        summary: 'Catálogo de produtos',
        security: [['partnerToken' => []]],
        tags: ['Parceiros'],
        parameters: [new OA\Parameter(name: 'credits', description: 'Saldo disponível do usuário', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 0, example: 1200))],
        responses: [
            new OA\Response(response: 200, description: 'Produtos', content: new OA\JsonContent(allOf: [
                new OA\Schema(ref: '#/components/schemas/ApiSuccess'),
                new OA\Schema(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product'))]),
            ])),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationFailed'),
        ],
    )]
    public function index(ListProductsRequest $request): JsonResponse
    {
        $credits = $request->credits();

        $products = Product::query()
            ->withStock()
            ->when($credits !== null, fn ($query) => $query->where('credit', '<=', $credits))
            ->orderByDesc('credit')
            ->get()
            ->when($credits !== null, fn ($items) => $items->filter(fn (Product $p) => $p->availableQuantity() > 0))
            ->values();

        return ApiResponse::success('Produtos recuperados com sucesso.', ProductResource::collection($products));
    }
}
