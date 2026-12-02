<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the `{ success, message, data }` envelope the totem and mobile
 * clients already consume.
 */
final class ApiResponse
{
    public static function success(string $message, mixed $data = null, int $status = Response::HTTP_OK): JsonResponse
    {
        return self::make(true, $message, $data, $status);
    }

    public static function error(string $message, int $status, mixed $data = null, ?array $errors = null): JsonResponse
    {
        return self::make(false, $message, $data, $status, $errors);
    }

    private static function make(bool $success, string $message, mixed $data, int $status, ?array $errors = null): JsonResponse
    {
        $payload = ['success' => $success, 'message' => $message];

        if ($success || $data !== null) {
            $payload['data'] = $data;
        }

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
