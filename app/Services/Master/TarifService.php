<?php

namespace App\Services\Master;

use App\Models\Master\Tarif;
use Illuminate\Support\Facades\DB;

class TarifService
{
    public function create(array $data): Tarif
    {
        if (! isset($data['kode_tarif']) || $data['kode_tarif'] === '') {
            $data['kode_tarif'] = $this->nextKodeTarif();
        }

        return DB::transaction(function () use ($data): Tarif {
            return Tarif::query()->create($data);
        });
    }

    public function update(Tarif $tarif, array $data): Tarif
    {
        // Kode tarif is immutable - ignore if provided
        unset($data['kode_tarif']);

        return DB::transaction(function () use ($tarif, $data): Tarif {
            $tarif->update($data);

            return $tarif->fresh();
        });
    }

    public function updateStatus(Tarif $tarif, bool $isActive): Tarif
    {
        return DB::transaction(function () use ($tarif, $isActive): Tarif {
            $tarif->update(['is_active' => $isActive]);

            return $tarif->fresh();
        });
    }

    public function nextKodeTarif(): string
    {
        $kodeKey = 'TAR';

        DB::table('tarif_code_sequences')
            ->insertOrIgnore([
                'kode_key' => $kodeKey,
                'nomor_terakhir' => 0,
            ]);

        $sequence = DB::table('tarif_code_sequences')
            ->where('kode_key', $kodeKey)
            ->lockForUpdate()
            ->first();

        $nextNumber = ($sequence->nomor_terakhir ?? 0) + 1;

        DB::table('tarif_code_sequences')
            ->where('kode_key', $kodeKey)
            ->update(['nomor_terakhir' => $nextNumber]);

        return sprintf('TAR%03d', $nextNumber);
    }

    public function maxExistingNumber(): int
    {
        $max = Tarif::query()
            ->where('kode_tarif', 'like', 'TAR%')
            ->max('kode_tarif');

        if ($max === null) {
            return 0;
        }

        $numberPart = substr($max, 3);

        return (int) $numberPart;
    }
}
