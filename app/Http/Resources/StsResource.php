<?php

namespace App\Http\Resources;

use App\Models\TmTransaksiOpd;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TmTransaksiOpd
 */
class StsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $ntb = trim((string) ($this->ntb ?? ''));
        $rawTotalBayar = is_numeric($this->total_bayar_bjb) && (int) $this->total_bayar_bjb > 0
            ? $this->total_bayar_bjb
            : $this->total_bayar;

        return [
            'id' => $this->id,
            'no_skrd' => $this->no_skrd,
            'no_bayar' => $this->masked_no_bayar,
            'nm_wajib_pajak' => $this->nm_wajib_pajak,
            'jenis_retribusi' => ($this->relationLoaded('jenisPendapatan') && $this->jenisPendapatan?->jenis_pendapatan !== null
                ? trim($this->jenisPendapatan->jenis_pendapatan)
                : null)
                ?? ($this->rincian_jenis_pendapatan !== null ? trim($this->rincian_jenis_pendapatan) : null),
            'ntb' => ($ntb !== '' && $ntb !== '-') ? $ntb : null,
            'tgl_bayar' => $this->tgl_bayar?->toDateTimeString(),
            'tgl_skrd_awal' => $this->tgl_skrd_awal?->toDateString(),
            'total_bayar' => is_numeric($rawTotalBayar) ? (int) $rawTotalBayar : null,
            'status_bayar' => (int) ($this->status_bayar ?? 0),
            'status_ttd' => (string) ($this->status_ttd ?? '0'),
        ];
    }
}
