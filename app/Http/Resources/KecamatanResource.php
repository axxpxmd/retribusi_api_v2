<?php

namespace App\Http\Resources;

use App\Models\Kecamatan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Kecamatan
 */
class KecamatanResource extends JsonResource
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
            'kode' => $this->kode,
            'n_kecamatan' => trim((string) $this->n_kecamatan),
        ];
    }
}
