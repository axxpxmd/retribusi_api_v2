<?php

namespace App\Http\Resources;

use App\Models\Kelurahan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Kelurahan
 */
class KelurahanResource extends JsonResource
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
            'n_kelurahan' => trim((string) $this->n_kelurahan),
            'kecamatan_id' => $this->kecamatan_id,
        ];
    }
}
