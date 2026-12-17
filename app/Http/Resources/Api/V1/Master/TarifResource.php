<?php

namespace App\Http\Resources\Api\V1\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TarifResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_tarif' => $this->kode_tarif,
            'nama_tarif' => $this->nama_tarif,
            'jenis' => $this->jenis,
            'tindakan_id' => $this->tindakan_id,
            'tindakan' => $this->whenLoaded('tindakan', fn () => [
                'id' => $this->tindakan->id,
                'kode' => $this->tindakan->kode,
                'nama_id' => $this->tindakan->nama_id,
            ]),
            'harga' => $this->harga !== null ? (float) $this->harga : 0.0,
            'keterangan' => $this->keterangan,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
