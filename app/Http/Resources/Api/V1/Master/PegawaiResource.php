<?php

namespace App\Http\Resources\Api\V1\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PegawaiResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $isIndexRequest = $request->routeIs('master.pegawai.index');

        return [
            'id' => $this->id,
            'kode_pegawai' => $this->kode_pegawai,
            'nip' => $this->nip,
            'nik' => $this->when(! $isIndexRequest, $this->nik),
            'nama' => $this->nama,
            'nama_lengkap' => $this->namaLengkap(),
            'gelar_depan' => $this->gelar_depan,
            'gelar_belakang' => $this->gelar_belakang,
            'jenis_kelamin' => $this->jenis_kelamin,
            'tempat_lahir' => $this->tempat_lahir,
            'tanggal_lahir' => $this->tanggal_lahir?->toDateString(),
            'agama' => $this->agama,
            'status_pernikahan' => $this->status_pernikahan,
            'has_foto' => filled($this->foto),
            'no_hp' => $this->no_hp,
            'email' => $this->email,
            'alamat' => $this->alamat,
            'rt' => $this->rt,
            'rw' => $this->rw,
            'kelurahan' => $this->kelurahan,
            'kecamatan' => $this->kecamatan,
            'kabupaten' => $this->kabupaten,
            'provinsi' => $this->provinsi,
            'kode_pos' => $this->kode_pos,
            'status_kepegawaian_id' => $this->status_kepegawaian_id,
            'pendidikan_id' => $this->pendidikan_id,
            'tanggal_masuk' => $this->tanggal_masuk?->toDateString(),
            'tanggal_keluar' => $this->tanggal_keluar?->toDateString(),
            'is_active' => $this->is_active,
            'status_kepegawaian' => new MasterDataResource($this->whenLoaded('statusKepegawaian')),
            'pendidikan' => new MasterDataResource($this->whenLoaded('pendidikan')),
            'profesi' => MasterDataResource::collection($this->whenLoaded('profesi')),
            'jabatan' => MasterDataResource::collection($this->whenLoaded('jabatan')),
            'unit_kerja' => MasterDataResource::collection($this->whenLoaded('unitKerja')),
            'dokumen' => PegawaiDokumenResource::collection($this->whenLoaded('dokumen')),
            'dokumen_count' => $this->whenCounted('dokumen'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
