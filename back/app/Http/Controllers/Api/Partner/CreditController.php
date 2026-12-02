<?php

namespace App\Http\Controllers\Api\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchCreditsRequest;
use App\Http\Resources\PendingCreditResource;
use App\Http\Responses\ApiResponse;
use App\Services\ParticipationService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class CreditController extends Controller
{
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
