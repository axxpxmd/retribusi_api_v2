<?php

namespace App\Support;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class ApiExceptionRenderer
{
    /**
     * Render exceptions as a consistent JSON error response for API requests.
     */
    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        if ($exception instanceof HttpResponseException) {
            return null;
        }

        if ($exception instanceof ValidationException) {
            return response()->json([
                'status' => false,
                'message' => 'Data yang dikirim tidak valid.',
                'errors' => $exception->errors(),
            ], $exception->status);
        }

        if ($exception instanceof AuthenticationException) {
            $message = $exception->getMessage();

            return response()->json([
                'status' => false,
                'message' => ($message !== '' && $message !== 'Unauthenticated.')
                    ? $message
                    : 'Tidak terautentikasi.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($exception instanceof AccessDeniedHttpException) {
            $message = $exception->getMessage();

            return response()->json([
                'status' => false,
                'message' => ($message !== '' && $message !== 'This action is unauthorized.')
                    ? $message
                    : 'Anda tidak memiliki akses untuk melakukan tindakan ini.',
            ], Response::HTTP_FORBIDDEN, $exception->getHeaders());
        }

        if ($exception instanceof NotFoundHttpException) {
            $message = $exception->getPrevious() instanceof ModelNotFoundException
                ? 'Data tidak ditemukan.'
                : 'Endpoint tidak ditemukan.';

            return response()->json([
                'status' => false,
                'message' => $message,
            ], Response::HTTP_NOT_FOUND, $exception->getHeaders());
        }

        if ($exception instanceof MethodNotAllowedHttpException) {
            return response()->json([
                'status' => false,
                'message' => 'Metode HTTP tidak diizinkan.',
            ], Response::HTTP_METHOD_NOT_ALLOWED, $exception->getHeaders());
        }

        if ($exception instanceof ThrottleRequestsException || $exception instanceof TooManyRequestsHttpException) {
            $headers = $exception->getHeaders();
            $payload = [
                'status' => false,
                'message' => 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
            ];

            if (isset($headers['Retry-After'])) {
                $payload['retry_after'] = (int) $headers['Retry-After'];
            }

            return response()->json($payload, Response::HTTP_TOO_MANY_REQUESTS, $headers);
        }

        if ($exception instanceof HttpExceptionInterface) {
            $statusCode = $exception->getStatusCode();
            $message = $exception->getMessage();

            return response()->json([
                'status' => false,
                'message' => $message !== ''
                    ? $message
                    : (Response::$statusTexts[$statusCode] ?? 'Terjadi kesalahan.'),
            ], $statusCode, $exception->getHeaders());
        }

        $payload = [
            'status' => false,
            'message' => 'Terjadi kesalahan pada server.',
        ];

        if (config('app.debug')) {
            $payload['debug'] = [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ];
        }

        return response()->json($payload, Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
