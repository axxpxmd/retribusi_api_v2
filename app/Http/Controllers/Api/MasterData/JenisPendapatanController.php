<?php

namespace App\Http\Controllers\Api\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Resources\JenisPendapatanResource;
use App\Models\TmOpd;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JenisPendapatanController extends Controller
{
    /**
     * Display a listing of jenis pendapatan for the OPD resolved from the API-Key header.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var TmOpd $opd */
        $opd = $request->attributes->get('opd');

        $jenisPendapatans = $opd->jenisPendapatans()
            ->orderBy('tmjenis_pendapatan.id')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Data jenis pendapatan berhasil diambil.',
            'opd' => [
                'id' => $opd->id,
                'kode' => $opd->kode,
                'n_opd' => $opd->n_opd,
                'initial' => $opd->initial,
            ],
            'data' => JenisPendapatanResource::collection($jenisPendapatans),
        ]);
    }
}
