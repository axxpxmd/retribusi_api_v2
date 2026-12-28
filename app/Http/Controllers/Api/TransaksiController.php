<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransaksiDetailResource;
use App\Models\TmOpd;
use App\Models\TmTransaksiOpd;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TransaksiController extends Controller
{
    /**
     * Display the latest transaction matching the given no_bayar for the OPD resolved from the API-Key header.
     */
    public function show(Request $request, string $noBayar): JsonResponse
    {
        $opd = $request->attributes->get('opd');

        if (! $opd instanceof TmOpd) {
            return response()->json([
                'status' => false,
                'message' => 'OPD untuk API-Key ini tidak ditemukan.',
            ], Response::HTTP_FORBIDDEN);
        }

        $transaksi = TmTransaksiOpd::query()
            ->select([
                'id',
                'id_opd',
                'id_jenis_pendapatan',
                'id_rincian_jenis_pendapatan',
                'rincian_jenis_pendapatan',
                'tgl_ttd',
                'nm_ttd',
                'nip_ttd',
                'nmr_daftar',
                'nm_wajib_pajak',
                'email',
                'no_telp',
                'alamat_wp',
                'lokasi',
                'kecamatan_id',
                'kelurahan_id',
                'uraian_retribusi',
                'no_skrd',
                'no_bayar',
                'jumlah_bayar',
                'denda',
                'diskon',
                'total_bayar',
                'total_bayar_bjb',
                'nomor_va_bjb',
                'chanel_bayar',
                'ntb',
                'tgl_bayar',
                'status_ttd',
                'status_bayar',
                'tgl_skrd_awal',
                'tgl_skrd_akhir',
                'tgl_strd_akhir',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'jenisPendapatan:id,jenis_pendapatan',
                'rincianJenisPendapatan:id,rincian_pendapatan',
                'kecamatan:id,n_kecamatan',
                'kelurahan:id,n_kelurahan',
            ])
            ->where('id_opd', $opd->id)
            ->where('no_bayar', trim($noBayar))
            ->orderByDesc('id')
            ->first();

        if (! $transaksi) {
            return response()->json([
                'status' => false,
                'message' => 'Data transaksi tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'status' => true,
            'message' => 'Data transaksi berhasil diambil.',
            'opd' => [
                'id' => $opd->id,
                'n_opd' => $opd->n_opd,
                'initial' => $opd->initial,
            ],
            'data' => new TransaksiDetailResource($transaksi),
        ]);
    }
}
