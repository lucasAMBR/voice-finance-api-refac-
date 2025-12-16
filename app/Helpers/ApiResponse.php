<?php

namespace App\Helpers;

use Symfony\Component\HttpFoundation\JsonResponse;

class ApiResponse
{
    public static function success(
        bool $error = false,
        mixed $data = null,
        string $message = 'Success',
        int $status = 200

    ): JsonResponse {
        return response()->json([
            'error' => $error,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function error(
        bool $error = true,
        mixed $data = null,
        string $message = 'Somethin goes wrong!',
        int $status = 400

    ): JsonResponse {
        return response()->json([
            'error' => $error,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
