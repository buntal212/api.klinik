<?php

namespace Database\Seeders\Master;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TindakanSeeder extends Seeder
{
    private const BATCH_SIZE = 500;

    public function run(): void
    {
        $this->importFromFile(database_path('data/icd/tindakan.json'));
    }

    /** @return array{total: int, inserted: int, updated: int} */
    public function importFromFile(string $filePath): array
    {
        $rows = $this->loadAndValidate($filePath);

        $inserted = 0;
        $updated = 0;

        DB::transaction(function () use ($rows, &$inserted, &$updated): void {
            foreach (array_chunk($rows, self::BATCH_SIZE) as $chunk) {
                DB::table('tindakan')->upsert(
                    $chunk,
                    ['kode'],
                    ['nama_en', 'nama_id', 'kategori', 'is_active', 'updated_at']
                );
                $inserted += count($chunk);
            }
        });

        $summary = [
            'total' => count($rows),
            'inserted' => $inserted,
            'updated' => $updated,
        ];

        $this->command?->info(sprintf(
            'Import tindakan selesai: Total=%d, Inserted/Updated=%d',
            $summary['total'],
            $summary['inserted']
        ));

        return $summary;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadAndValidate(string $filePath): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException("Berkas dataset tindakan tidak ditemukan: {$filePath}");
        }

        $decoded = json_decode((string) file_get_contents($filePath), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Format JSON dataset tindakan tidak valid.');
        }

        $rows = [];
        $seenCodes = [];

        foreach ($decoded as $index => $item) {
            if (! is_array($item)) {
                throw new RuntimeException("Baris tindakan ke-{$index} tidak valid.");
            }

            $kode = trim((string) ($item['kode'] ?? ''));
            $namaEn = trim((string) ($item['nama_en'] ?? ''));
            $namaId = trim((string) ($item['nama_id'] ?? ''));
            $kategori = trim((string) ($item['kategori'] ?? ''));

            if ($kode === '' || mb_strlen($kode) > 10) {
                throw new RuntimeException("Kode tindakan tidak valid: '{$kode}'.");
            }

            if ($namaEn === '' || mb_strlen($namaEn) > 255) {
                throw new RuntimeException("Nama EN tindakan untuk kode '{$kode}' tidak valid.");
            }

            if ($namaId === '' || mb_strlen($namaId) > 255) {
                throw new RuntimeException("Nama ID tindakan untuk kode '{$kode}' tidak valid.");
            }

            if ($kategori === '' || mb_strlen($kategori) > 150) {
                throw new RuntimeException("Kategori tindakan untuk kode '{$kode}' tidak valid.");
            }

            if (isset($seenCodes[$kode])) {
                throw new RuntimeException("Ditemukan kode tindakan duplikat: '{$kode}'.");
            }
            $seenCodes[$kode] = true;

            $rows[] = [
                'kode' => $kode,
                'nama_en' => $namaEn,
                'nama_id' => $namaId,
                'kategori' => $kategori,
                'is_active' => true,
            ];
        }

        return $rows;
    }
}
