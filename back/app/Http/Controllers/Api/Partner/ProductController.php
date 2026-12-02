<?php

namespace App\Http\Controllers\Api\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListProductsRequest;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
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
