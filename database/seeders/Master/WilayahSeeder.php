<?php

namespace Database\Seeders\Master;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WilayahSeeder extends Seeder
{
    private const BATCH_SIZE = 500;

    public function run(): void
    {
        $this->importFromDirectory(database_path('data/wilayah'));
    }

    /** @return array{provinsi: int, kabupaten: int, kecamatan: int, kelurahan: int} */
    public function importFromDirectory(string $directory): array
    {
        $provinsiRows = $this->loadAndValidateLevel(
            $directory.DIRECTORY_SEPARATOR.'provinsi.json',
            'provinsi',
            '/^\d{2}$/',
        );
        $provinsiSet = array_fill_keys(array_column($provinsiRows, 'kode'), true);

        $kabupatenRows = $this->loadAndValidateLevel(
            $directory.DIRECTORY_SEPARATOR.'kabupaten.json',
            'kabupaten',
            '/^\d{2}\.\d{2}$/',
            'provinsi_kode',
            $provinsiSet,
        );
        $kabupatenSet = array_fill_keys(array_column($kabupatenRows, 'kode'), true);

        $kecamatanRows = $this->loadAndValidateLevel(
            $directory.DIRECTORY_SEPARATOR.'kecamatan.json',
            'kecamatan',
            '/^\d{2}\.\d{2}\.\d{2}$/',
            'kabupaten_kode',
            $kabupatenSet,
        );
        $kecamatanSet = array_fill_keys(array_column($kecamatanRows, 'kode'), true);

        $kelurahanRows = $this->loadAndValidateLevel(
            $directory.DIRECTORY_SEPARATOR.'kelurahan.json',
            'kelurahan',
            '/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/',
            'kecamatan_kode',
            $kecamatanSet,
        );

        DB::transaction(function () use ($provinsiRows, $kabupatenRows, $kecamatanRows, $kelurahanRows): void {
            $this->upsertBatches('provinsi', $provinsiRows, ['nama']);
            $this->upsertBatches('kabupaten', $kabupatenRows, ['provinsi_kode', 'nama']);
            $this->upsertBatches('kecamatan', $kecamatanRows, ['kabupaten_kode', 'nama']);
            $this->upsertBatches('kelurahan', $kelurahanRows, ['kecamatan_kode', 'nama']);
        });

        $summary = [
            'provinsi' => count($provinsiRows),
            'kabupaten' => count($kabupatenRows),
            'kecamatan' => count($kecamatanRows),
            'kelurahan' => count($kelurahanRows),
        ];

        $this->command?->info(sprintf(
            'Import wilayah selesai: Provinsi=%d, Kabupaten/Kota=%d, Kecamatan=%d, Desa/Kelurahan=%d',
            $summary['provinsi'],
            $summary['kabupaten'],
            $summary['kecamatan'],
            $summary['kelurahan'],
        ));

        return $summary;
    }

    /**
     * @param  array<string, true>|null  $parentSet
     * @return list<array<string, string>>
     */
    private function loadAndValidateLevel(
        string $filePath,
        string $level,
        string $kodePattern,
        ?string $parentColumn = null,
        ?array $parentSet = null,
    ): array {
        if (! is_file($filePath)) {
            throw new RuntimeException("Berkas dataset wilayah tidak ditemukan: {$filePath}");
        }

        $decoded = json_decode((string) file_get_contents($filePath), true);
        if (! is_array($decoded)) {
            throw new RuntimeException("Format JSON dataset {$level} tidak valid.");
        }

        $rows = [];
        $seenCodes = [];

        foreach ($decoded as $index => $item) {
            if (! is_array($item)) {
                throw new RuntimeException("Baris {$level} ke-{$index} tidak valid.");
            }

            $kode = trim((string) ($item['kode'] ?? ''));
            $nama = trim((string) ($item['nama'] ?? ''));

            if (preg_match($kodePattern, $kode) !== 1) {
                throw new RuntimeException("Kode {$level} tidak sesuai format Kemendagri: '{$kode}'.");
            }

            if ($nama === '' || mb_strlen($nama) > 150) {
                throw new RuntimeException("Nama {$level} untuk kode '{$kode}' tidak valid.");
            }

            if (isset($seenCodes[$kode])) {
                throw new RuntimeException("Ditemukan kode {$level} duplikat: '{$kode}'.");
            }
            $seenCodes[$kode] = true;

            $row = [
                'kode' => $kode,
                'nama' => $nama,
            ];

            if ($parentColumn !== null) {
                $parentKode = trim((string) ($item[$parentColumn] ?? ''));
                $expectedParent = substr($kode, 0, strrpos($kode, '.'));

                if ($parentKode !== $expectedParent || ! isset($parentSet[$parentKode])) {
                    throw new RuntimeException(
                        "Relasi parent {$level} '{$kode}' -> '{$parentKode}' tidak valid atau orphan."
                    );
                }

                $row[$parentColumn] = $parentKode;
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param  list<array<string, string>>  $rows
     * @param  list<string>  $updateColumns
     */
    private function upsertBatches(string $table, array $rows, array $updateColumns): void
    {
        foreach (array_chunk($rows, self::BATCH_SIZE) as $chunk) {
            DB::table($table)->upsert($chunk, ['kode'], $updateColumns);
        }
    }
}
