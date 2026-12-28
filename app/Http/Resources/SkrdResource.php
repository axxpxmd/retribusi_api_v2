<?php

namespace App\Http\Resources;

use App\Models\TmTransaksiOpd;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TmTransaksiOpd
 */
class SkrdResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'no_skrd' => $this->no_skrd,
            'no_bayar' => $this->masked_no_bayar,
            'nm_wajib_pajak' => $this->nm_wajib_pajak,
            'jenis_retribusi' => ($this->relationLoaded('jenisPendapatan') ? $this->jenisPendapatan?->jenis_pendapatan : null)
                ?? $this->rincian_jenis_pendapatan,
            'rincian_jenis_pendapatan' => $this->rincian_jenis_pendapatan,
            'uraian_retribusi' => $this->uraian_retribusi,
            'opd_initial' => $this->whenLoaded(
                'opd',
                fn (): ?string => $this->opd?->initial,
            ),
            'tgl_skrd_awal' => $this->tgl_skrd_awal?->toDateString(),
            'tgl_skrd_akhir' => $this->tgl_skrd_akhir?->toDateString(),
            'jumlah_bayar' => is_numeric($this->jumlah_bayar) ? (int) $this->jumlah_bayar : null,
            'denda' => is_numeric($this->denda) ? (int) $this->denda : null,
            'total_bayar' => is_numeric($this->total_bayar) ? (int) $this->total_bayar : null,
            'status_ttd' => (string) ($this->status_ttd ?? '0'),
            'status_ttd_label' => $this->status_ttd_label,
        ];
    }
}
