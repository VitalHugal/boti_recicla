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
use Symfony\Component\HttpFoundation\Response;

class WeighingController extends Controller
{
    public function __construct(private readonly ParticipationService $participations) {}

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

    public function status(User $user): JsonResponse
    {
        return ApiResponse::success(
            'Dados recuperados com sucesso.',
            $this->participations->forUser($user)->weighingStatus(),
        );
    }

    public function confirm(ConfirmWeighingRequest $request, User $user): JsonResponse
    {
        $this->participations->confirm($user);

        return ApiResponse::success('Pesagem confirmada.');
    }

    public function results(RecordResultsRequest $request, User $user): JsonResponse
    {
        $this->participations->recordResults($user, $request->integer('credits'), $request->integer('weight'));

        return ApiResponse::success('Dados registrados com sucesso.');
    }

    public function finishInteraction(FinishInteractionRequest $request, User $user): JsonResponse
    {
        $this->participations->finishInteraction($user);

        return ApiResponse::success('Dados registrados com sucesso.');
    }

    public function timeout(User $user): JsonResponse
    {
        $this->participations->timeout($user);

        return ApiResponse::success('Participação finalizada com sucesso.');
    }
}
