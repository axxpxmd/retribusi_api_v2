<?php

namespace App\Http\Resources;

use App\Models\TmTransaksiOpd;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TmTransaksiOpd
 */
class TransaksiDetailResource extends JsonResource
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
            'nmr_daftar' => $this->nmr_daftar,
            'wajib_pajak' => [
                'nm_wajib_pajak' => $this->nm_wajib_pajak,
                'no_telp' => $this->no_telp,
                'email' => $this->email,
                'alamat_wp' => $this->alamat_wp,
                'lokasi' => $this->lokasi,
                'kecamatan' => $this->whenLoaded(
                    'kecamatan',
                    fn (): ?string => $this->kecamatan?->n_kecamatan !== null
                        ? trim($this->kecamatan->n_kecamatan)
                        : null,
                ),
                'kelurahan' => $this->whenLoaded(
                    'kelurahan',
                    fn (): ?string => $this->kelurahan?->n_kelurahan !== null
                        ? trim($this->kelurahan->n_kelurahan)
                        : null,
                ),
            ],
            'jenis_pendapatan' => $this->whenLoaded(
                'jenisPendapatan',
                fn (): ?string => $this->jenisPendapatan?->jenis_pendapatan !== null
                    ? trim($this->jenisPendapatan->jenis_pendapatan)
                    : null,
            ),
            'rincian_jenis_pendapatan' => $this->rincian_jenis_pendapatan !== null && trim($this->rincian_jenis_pendapatan) !== ''
                ? trim($this->rincian_jenis_pendapatan)
                : ($this->relationLoaded('rincianJenisPendapatan') && $this->rincianJenisPendapatan?->rincian_pendapatan !== null
                    ? trim($this->rincianJenisPendapatan->rincian_pendapatan)
                    : null),
            'uraian_retribusi' => $this->uraian_retribusi,
            'ketetapan' => is_numeric($this->jumlah_bayar) ? (int) $this->jumlah_bayar : null,
            'denda' => is_numeric($this->denda) ? (int) $this->denda : null,
            'diskon' => is_numeric($this->diskon) ? (int) $this->diskon : null,
            'total_bayar' => is_numeric($rawTotalBayar) ? (int) $rawTotalBayar : null,
            'status_bayar' => (int) ($this->status_bayar ?? 0),
            'status_bayar_label' => (int) ($this->status_bayar ?? 0) === 1 ? 'Sudah Bayar' : 'Belum Bayar',
            'nomor_va_bjb' => $this->nomor_va_bjb,
            'chanel_bayar' => $this->chanel_bayar,
            'tgl_bayar' => $this->tgl_bayar?->toDateTimeString(),
            'ntb' => ($ntb !== '' && $ntb !== '-') ? $ntb : null,
            'status_ttd' => (string) ($this->status_ttd ?? '0'),
            'status_ttd_label' => $this->status_ttd_label,
            'nm_ttd' => $this->nm_ttd,
            'nip_ttd' => $this->nip_ttd,
            'tgl_ttd' => $this->tgl_ttd?->toDateString(),
            'tgl_skrd_awal' => $this->tgl_skrd_awal?->toDateString(),
            'tgl_skrd_akhir' => $this->tgl_skrd_akhir?->toDateString(),
            'tgl_strd_akhir' => $this->tgl_strd_akhir?->toDateString(),
            'created_by' => $this->created_by !== null && trim($this->created_by) !== ''
                ? trim($this->created_by)
                : null,
            'updated_by' => $this->updated_by !== null && trim($this->updated_by) !== ''
                ? trim($this->updated_by)
                : null,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
