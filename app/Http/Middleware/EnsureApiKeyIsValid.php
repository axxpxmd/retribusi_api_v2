<?php

namespace App\Http\Middleware;

use App\Models\TmPengguna;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiKeyIsValid
{
    /**
     * Validate the API-Key header against tmpenggunas and attach the resolved pengguna and opd.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = trim((string) $request->header('API-Key', ''));

        if ($apiKey === '') {
            return response()->json([
                'status' => false,
                'message' => 'Header API-Key wajib diisi.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $pengguna = TmPengguna::query()
            ->with('opd')
            ->where('api_key', $apiKey)
            ->first();

        if (! $pengguna || ! hash_equals((string) $pengguna->api_key, $apiKey)) {
            return response()->json([
                'status' => false,
                'message' => 'API-Key tidak valid.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $pengguna->opd_id || ! $pengguna->opd) {
            return response()->json([
                'status' => false,
                'message' => 'OPD untuk API-Key ini tidak ditemukan.',
            ], Response::HTTP_FORBIDDEN);
        }

        $request->attributes->set('pengguna', $pengguna);
        $request->attributes->set('opd', $pengguna->opd);

        return $next($request);
    }
}
