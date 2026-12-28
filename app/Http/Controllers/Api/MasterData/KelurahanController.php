<?php

namespace App\Http\Controllers\Api\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Resources\KecamatanResource;
use App\Http\Resources\KelurahanResource;
use App\Models\Kecamatan;
use Illuminate\Http\JsonResponse;

class KelurahanController extends Controller
{
    private const int KABUPATEN_ID = 40;

    /**
     * Display a listing of kelurahan for a kecamatan within kabupaten_id = 40.
     */
    public function index(int $kecamatanId): JsonResponse
    {
        $kecamatan = Kecamatan::query()
            ->select(['id', 'kode', 'n_kecamatan', 'kabupaten_id'])
            ->where('kabupaten_id', self::KABUPATEN_ID)
            ->findOrFail($kecamatanId);

        $kelurahans = $kecamatan->kelurahans()
            ->select(['id', 'kode', 'n_kelurahan', 'kecamatan_id'])
            ->orderBy('id')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Data kelurahan berhasil diambil.',
            'kecamatan' => new KecamatanResource($kecamatan),
            'data' => KelurahanResource::collection($kelurahans),
        ]);
    }
}
