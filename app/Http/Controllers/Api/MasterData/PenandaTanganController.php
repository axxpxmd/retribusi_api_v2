<?php

namespace App\Http\Controllers\Api\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Resources\PenandaTanganResource;
use App\Models\TmOpd;
use App\Models\TrTtdOpd;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PenandaTanganController extends Controller
{
    /**
     * Display a listing of penanda tangan for the OPD resolved from the API-Key header.
     */
    public function index(Request $request): JsonResponse
    {
        $opd = $request->attributes->get('opd');

        if (! $opd instanceof TmOpd) {
            return response()->json([
                'status' => false,
                'message' => 'OPD untuk API-Key ini tidak ditemukan.',
            ], Response::HTTP_FORBIDDEN);
        }

        $penandaTangans = TrTtdOpd::query()
            ->select(['id', 'id_opd', 'user_id'])
            ->with('pengguna:id,user_id,full_name,nip')
            ->where('id_opd', $opd->id)
            ->whereHas('pengguna')
            ->orderBy('id')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Data penanda tangan berhasil diambil.',
            'opd' => [
                'id' => $opd->id,
                'kode' => $opd->kode,
                'n_opd' => $opd->n_opd,
                'initial' => $opd->initial,
            ],
            'data' => PenandaTanganResource::collection($penandaTangans),
        ]);
    }
}
