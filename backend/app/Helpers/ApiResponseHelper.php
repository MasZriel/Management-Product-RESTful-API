<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ApiResponseHelper
{
    /**
     * Metode dasar untuk membangun respons. Dibuat `protected` agar hanya bisa diakses dari dalam kelas ini.
     *
     * @param int $code
     * @param bool $success
     * @param string $message
     * @param mixed $data
     * @param int $httpStatusCode
     * @return JsonResponse
     */
    protected static function buildResponse(int $code, bool $success, string $message, $data, int $httpStatusCode): JsonResponse
    {
        return response()->json([
            'code'    => $code,
            'success' => $success,
            'message' => $message,
            'data'    => $data,
        ], $httpStatusCode);
    }

    /**
     * Respons untuk HTTP 200 OK.
     *
     * @param mixed $data
     * @param string $message
     * @return JsonResponse
     */
    public static function success($data = [], string $message = ''): JsonResponse
    {
        return self::buildResponse(200, true, $message, $data, 200);
    }

    /**
     * Respons untuk HTTP 201 Created.
     *
     * @param mixed $data
     * @param string $message
     * @return JsonResponse
     */
    public static function created($data = [], string $message = ''): JsonResponse
    {
        return self::buildResponse(201, true, $message, $data, 201);
    }

    /**
     * Respons untuk HTTP 404 Not Found.
     *
     * @param string $message
     * @return JsonResponse
     */
    public static function notFound(string $message = ''): JsonResponse
    {
        return self::buildResponse(404, false, $message, [], 404);
    }

    /**
     * Respons untuk HTTP 422 Unprocessable Entity (Validation Error).
     *
     * @param mixed $errors
     * @param string $message
     * @return JsonResponse
     */
    public static function validationError($errors, string $message = 'Validation errors'): JsonResponse
    {
        return self::buildResponse(422, false, $message, $errors, 422);
    }

    /**
     * Respons untuk HTTP 403 Forbidden.
     *
     * @param string $message
     * @return JsonResponse
     */
    public static function forbidden(string $message = ''): JsonResponse
    {
        return self::buildResponse(403, false, $message, [], 403);
    }

    /**
     * Respons untuk HTTP 401 Unauthorized.
     *
     * @param string $message
     * @return JsonResponse
     */
    public static function unauthorized(string $message = ''): JsonResponse
    {
        return self::buildResponse(401, false, $message, [], 401);
    }

    /**
     * Respons untuk error umum (500 Internal Server Error atau lainnya).
     *
     * @param string $message
     * @param int $httpStatusCode
     * @return JsonResponse
     */
    public static function error(string $message = '', int $httpStatusCode = 500): JsonResponse
    {
        return self::buildResponse($httpStatusCode, false, $message, [], $httpStatusCode);
    }
}

