<?php

namespace App\Http\Resources\Api\V1\Pengaturan;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminMenuResource extends JsonResource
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
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'icon' => $this->icon,
            'warna' => $this->warna,
            'route' => $this->route,
            'urutan' => $this->urutan,
            'submenus' => AdminSubResource::collection($this->whenLoaded('subs')),
        ];
    }
}
