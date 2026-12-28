<?php

namespace App\Http\Controllers\Api\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Resources\RincianJenisPendapatanResource;
use App\Models\TmOpd;
use App\Models\TmRincianJenisPendapatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RincianJenisPendapatanController extends Controller
{
    /**
     * Display a listing of rincian jenis pendapatan for the OPD resolved from the API-Key header.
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

        $validated = $request->validate([
            'id_jenis_pendapatan' => ['nullable', 'integer', 'min:1'],
        ]);

        $rincianPendapatans = TmRincianJenisPendapatan::query()
            ->select([
                'id',
                'id_jenis_pendapatan',
                'rincian_pendapatan',
                'nmr_rekening',
                'nmr_rekening_denda',
            ])
            ->with('jenisPendapatan:id,jenis_pendapatan')
            ->whereHas(
                'jenisPendapatan.opds',
                fn (Builder $query): Builder => $query->where('tmopds.id', $opd->id),
            )
            ->when(
                isset($validated['id_jenis_pendapatan']),
                fn (Builder $query): Builder => $query->where('id_jenis_pendapatan', (int) $validated['id_jenis_pendapatan']),
            )
            ->orderBy('id_jenis_pendapatan')
            ->orderBy('id')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Data rincian jenis pendapatan berhasil diambil.',
            'opd' => [
                'id' => $opd->id,
                'kode' => $opd->kode,
                'n_opd' => $opd->n_opd,
                'initial' => $opd->initial,
            ],
            'data' => RincianJenisPendapatanResource::collection($rincianPendapatans),
        ]);
    }
}
