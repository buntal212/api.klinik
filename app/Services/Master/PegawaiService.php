<?php

namespace App\Services\Master;

use App\Models\Master\Pegawai;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PegawaiService
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Pegawai
    {
        return DB::transaction(function () use ($data): Pegawai {
            $pegawai = Pegawai::query()->create([
                ...Arr::except($data, ['kode_pegawai', 'profesi_ids', 'jabatan_ids', 'unit_kerja_ids', 'remove_foto']),
                'kode_pegawai' => $this->nextKodePegawai(),
            ]);

            $this->syncRelations($pegawai, $data);

            return $pegawai;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Pegawai $pegawai, array $data): Pegawai
    {
        return DB::transaction(function () use ($pegawai, $data): Pegawai {
            $pegawai->update(Arr::except($data, ['kode_pegawai', 'profesi_ids', 'jabatan_ids', 'unit_kerja_ids', 'remove_foto']));
            $this->syncRelations($pegawai, $data);

            return $pegawai;
        });
    }

    /** @param array<string, mixed> $data */
    private function syncRelations(Pegawai $pegawai, array $data): void
    {
        $map = [
            'profesi' => 'profesi_ids',
            'jabatan' => 'jabatan_ids',
            'unitKerja' => 'unit_kerja_ids',
        ];

        foreach ($map as $relation => $key) {
            if (array_key_exists($key, $data)) {
                $ids = array_values(array_unique(array_map('intval', $data[$key] ?? [])));
                $pegawai->{$relation}()->sync($ids);
            }
        }
    }

    private function nextKodePegawai(): string
    {
        $periode = now()->format('Ym');

        DB::table('pegawai_code_sequences')->insertOrIgnore([
            'periode' => $periode,
            'nomor_terakhir' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('pegawai_code_sequences')
            ->where('periode', $periode)
            ->lockForUpdate()
            ->first();

        $nextNumber = $sequence->nomor_terakhir + 1;

        DB::table('pegawai_code_sequences')
            ->where('id', $sequence->id)
            ->update([
                'nomor_terakhir' => $nextNumber,
                'updated_at' => now(),
            ]);

        return sprintf('PGW-%s-%04d', $periode, $nextNumber);
    }
}
