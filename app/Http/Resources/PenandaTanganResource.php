<?php

namespace App\Http\Resources;

use App\Models\TrTtdOpd;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TrTtdOpd
 */
class PenandaTanganResource extends JsonResource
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
            'nama' => $this->whenLoaded(
                'pengguna',
                fn (): ?string => $this->pengguna?->full_name,
            ),
            'nip' => $this->whenLoaded(
                'pengguna',
                fn (): ?string => $this->pengguna?->nip,
            ),
        ];
    }
}
