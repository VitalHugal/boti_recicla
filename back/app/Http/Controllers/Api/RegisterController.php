<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Responses\ApiResponse;
use App\Services\UserRegistrationService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class RegisterController extends Controller
{
    public function __invoke(RegisterUserRequest $request, UserRegistrationService $registration): JsonResponse
    {
        ['user' => $user, 'token' => $token] = $registration->register($request->validated());

        return ApiResponse::success('Registrado com sucesso.', [
            'id_user_register' => $user->id,
            'token' => $token,
        ], Response::HTTP_CREATED);
    }
}
