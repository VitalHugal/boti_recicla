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
use Symfony\Component\HttpFoundation\Response;

class WeighingController extends Controller
{
    public function __construct(private readonly ParticipationService $participations) {}

    public function start(StartWeighingRequest $request, User $user): JsonResponse
    {
        $participation = $this->participations->start($user);

        return ApiResponse::success('Pesagem iniciada com sucesso.', [
            'id_participation' => $participation->id,
            'id_user_participation' => $user->id,
        ], Response::HTTP_CREATED);
    }

    public function finish(FinishWeighingRequest $request, User $user): JsonResponse
    {
        $this->participations->finishWeighing($user);

        return ApiResponse::success('Pesagem finalizada com sucesso.');
    }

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
