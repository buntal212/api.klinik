<?php

namespace App\Http\Resources\Api\V1\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ObatResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_kfa' => $this->kode_kfa,
            'nama_obat' => $this->nama_obat,
            'jenis' => $this->jenis,
            'bentuk_sediaan' => $this->bentuk_sediaan,
            'kekuatan' => $this->kekuatan,
            'satuan' => $this->satuan,
            'harga' => $this->harga !== null ? (float) $this->harga : null,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
