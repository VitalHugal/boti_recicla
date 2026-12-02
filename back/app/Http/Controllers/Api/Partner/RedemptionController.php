<?php

namespace App\Http\Controllers\Api\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\RedeemProductRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use App\Models\User;
use App\Services\RedemptionService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class RedemptionController extends Controller
{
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
