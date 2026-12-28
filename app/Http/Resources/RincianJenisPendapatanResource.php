<?php

namespace App\Http\Resources;

use App\Models\TmRincianJenisPendapatan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TmRincianJenisPendapatan
 */
class RincianJenisPendapatanResource extends JsonResource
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
            'jenis_pendapatan' => $this->whenLoaded(
                'jenisPendapatan',
                fn (): ?string => $this->jenisPendapatan?->jenis_pendapatan,
            ),
            'rincian_pendapatan' => $this->rincian_pendapatan,
            'nmr_rekening' => $this->nmr_rekening,
            'nmr_rekening_denda' => $this->nmr_rekening_denda,
        ];
    }
}
