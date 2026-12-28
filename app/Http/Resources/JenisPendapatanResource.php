<?php

namespace App\Http\Resources;

use App\Models\TmJenisPendapatan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TmJenisPendapatan
 */
class JenisPendapatanResource extends JsonResource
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
            'jenis_pendapatan' => $this->jenis_pendapatan,
            'target_pendapatan' => $this->target_pendapatan,
        ];
    }
}
