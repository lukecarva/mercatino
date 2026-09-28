<?php

namespace App\Http\Resources;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiResource extends JsonResource
{
    public static function success(mixed $data, string $message = '', int $status = 200): JsonResponse
    {
        $body = ['data' => $data];

        if ($message) {
            $body['message'] = $message;
        }

        return response()->json($body, $status);
    }

    public static function error(string $message, int $status = 400, array $errors = []): JsonResponse
    {
        $body = ['message' => $message];

        if ($errors) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }
}
