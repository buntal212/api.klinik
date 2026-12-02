<?php

namespace App\Services\Master;

use App\Models\Master\SistemBayar;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SistemBayarService
{
    /** @param array<string, mixed> $data */
    public function create(array $data): SistemBayar
    {
        return DB::transaction(function () use ($data): SistemBayar {
            $payload = Arr::except($data, ['kode_sistem_bayar']);
            $payload['is_active'] = $payload['is_active'] ?? true;
            $payload['kode_sistem_bayar'] = $this->nextKodeSistemBayar();

            return SistemBayar::query()->create($payload);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(SistemBayar $sistemBayar, array $data): SistemBayar
    {
        return DB::transaction(function () use ($sistemBayar, $data): SistemBayar {
            $sistemBayar->update(Arr::except($data, ['kode_sistem_bayar']));

            return $sistemBayar->refresh();
        });
    }

    public function updateStatus(SistemBayar $sistemBayar, bool $isActive): SistemBayar
    {
        $sistemBayar->update(['is_active' => $isActive]);

        return $sistemBayar->refresh();
    }

    private function nextKodeSistemBayar(): string
    {
        $key = 'sistem_bayar';

        DB::table('sistem_bayar_code_sequences')->insertOrIgnore([
            'kode_key' => $key,
            'nomor_terakhir' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('sistem_bayar_code_sequences')
            ->where('kode_key', $key)
            ->lockForUpdate()
            ->first();

        $baseNumber = max((int) $sequence->nomor_terakhir, $this->maxExistingNumber());
        $nextNumber = $baseNumber + 1;

        DB::table('sistem_bayar_code_sequences')
            ->where('id', $sequence->id)
            ->update([
                'nomor_terakhir' => $nextNumber,
                'updated_at' => now(),
            ]);

        return sprintf('SB%03d', $nextNumber);
    }

    private function maxExistingNumber(): int
    {
        $max = 0;

        $codes = SistemBayar::query()
            ->where('kode_sistem_bayar', 'like', 'SB%')
            ->pluck('kode_sistem_bayar');

        foreach ($codes as $code) {
            if (preg_match('/^SB(\d+)$/', (string) $code, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return $max;
    }
}
