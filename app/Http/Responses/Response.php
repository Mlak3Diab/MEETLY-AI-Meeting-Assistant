<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

class Response
{
    public static function success($message, $data = [], $code = 200): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    public static function error($message, $code = 500): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], $code);
    }

    public static function validation($message, $code = 422): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], $code);
    }
}
