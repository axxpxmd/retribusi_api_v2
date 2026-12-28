<?php

namespace App\Http\Controllers\Api\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Resources\KecamatanResource;
use App\Models\Kecamatan;
use Illuminate\Http\JsonResponse;

class KecamatanController extends Controller
{
    private const int KABUPATEN_ID = 40;

    /**
     * Display a listing of kecamatan for kabupaten_id = 40.
     */
    public function index(): JsonResponse
    {
        $kecamatans = Kecamatan::query()
            ->select(['id', 'kode', 'n_kecamatan'])
            ->where('kabupaten_id', self::KABUPATEN_ID)
            ->orderBy('id')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Data kecamatan berhasil diambil.',
            'data' => KecamatanResource::collection($kecamatans),
        ]);
    }
}
