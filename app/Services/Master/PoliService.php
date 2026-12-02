<?php

namespace App\Services\Master;

use App\Models\Master\Poli;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PoliService
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Poli
    {
        return DB::transaction(function () use ($data): Poli {
            $payload = Arr::except($data, ['kode_poli']);
            $payload['is_active'] = $payload['is_active'] ?? true;
            $payload['kode_poli'] = $this->nextKodePoli();

            return Poli::query()->create($payload);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Poli $poli, array $data): Poli
    {
        return DB::transaction(function () use ($poli, $data): Poli {
            $poli->update(Arr::except($data, ['kode_poli']));

            return $poli->refresh();
        });
    }

    public function updateStatus(Poli $poli, bool $isActive): Poli
    {
        $poli->update(['is_active' => $isActive]);

        return $poli->refresh();
    }

    private function nextKodePoli(): string
    {
        $key = 'poli';

        DB::table('poli_code_sequences')->insertOrIgnore([
            'kode_key' => $key,
            'nomor_terakhir' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('poli_code_sequences')
            ->where('kode_key', $key)
            ->lockForUpdate()
            ->first();

        $baseNumber = max((int) $sequence->nomor_terakhir, $this->maxExistingPoliNumber());
        $nextNumber = $baseNumber + 1;

        DB::table('poli_code_sequences')
            ->where('id', $sequence->id)
            ->update([
                'nomor_terakhir' => $nextNumber,
                'updated_at' => now(),
            ]);

        return sprintf('POL%03d', $nextNumber);
    }

    private function maxExistingPoliNumber(): int
    {
        $max = 0;

        $codes = Poli::query()
            ->where('kode_poli', 'like', 'POL%')
            ->pluck('kode_poli');

        foreach ($codes as $code) {
            if (preg_match('/^POL(\d+)$/', (string) $code, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return $max;
    }
}
