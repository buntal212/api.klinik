<?php

namespace Database\Seeders\Master;

use App\Models\Master\Obat;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ObatSeeder extends Seeder
{
    /** @var list<array<string, mixed>> */
    private const DEFAULT_OBAT = [
        [
            'kode_kfa' => 'KFA001',
            'nama_obat' => 'Paracetamol 500mg',
            'jenis' => 'Farmasi',
            'bentuk_sediaan' => 'Tablet',
            'kekuatan' => '500 mg',
            'satuan' => 'Tablet',
            'harga' => 1500.00,
            'is_active' => true,
        ],
        [
            'kode_kfa' => 'KFA002',
            'nama_obat' => 'Amoxicillin 500mg',
            'jenis' => 'Farmasi',
            'bentuk_sediaan' => 'Kapsul',
            'kekuatan' => '500 mg',
            'satuan' => 'Kapsul',
            'harga' => 3500.00,
            'is_active' => true,
        ],
        [
            'kode_kfa' => 'KFA003',
            'nama_obat' => 'Vitamin C 500mg',
            'jenis' => 'Farmasi',
            'bentuk_sediaan' => 'Tablet',
            'kekuatan' => '500 mg',
            'satuan' => 'Tablet',
            'harga' => 2000.00,
            'is_active' => true,
        ],
        [
            'kode_kfa' => 'KFA004',
            'nama_obat' => 'Ibuprofen 400mg',
            'jenis' => 'Farmasi',
            'bentuk_sediaan' => 'Tablet',
            'kekuatan' => '400 mg',
            'satuan' => 'Tablet',
            'harga' => 2500.00,
            'is_active' => true,
        ],
        [
            'kode_kfa' => 'KFA005',
            'nama_obat' => 'Omeprazole 20mg',
            'jenis' => 'Farmasi',
            'bentuk_sediaan' => 'Kapsul',
            'kekuatan' => '20 mg',
            'satuan' => 'Kapsul',
            'harga' => 4000.00,
            'is_active' => true,
        ],
        [
            'kode_kfa' => 'KFA006',
            'nama_obat' => 'Sering Infus 500ml',
            'jenis' => 'Alkes',
            'bentuk_sediaan' => 'Set',
            'kekuatan' => '500 ml',
            'satuan' => 'Set',
            'harga' => 15000.00,
            'is_active' => true,
        ],
        [
            'kode_kfa' => 'KFA007',
            'nama_obat' => 'Masker Medis 3 Lapis',
            'jenis' => 'Alkes',
            'bentuk_sediaan' => 'Unit',
            'kekuatan' => null,
            'satuan' => 'Unit',
            'harga' => 1000.00,
            'is_active' => true,
        ],
        [
            'kode_kfa' => 'KFA008',
            'nama_obat' => 'Kasa Steril 5x5cm',
            'jenis' => 'Alkes',
            'bentuk_sediaan' => 'Lembar',
            'kekuatan' => '5x5 cm',
            'satuan' => 'Lembar',
            'harga' => 500.00,
            'is_active' => true,
        ],
        [
            'kode_kfa' => 'KFA009',
            'nama_obat' => 'Hanscoat 10cm x 4m',
            'jenis' => 'Alkes',
            'bentuk_sediaan' => 'Gulung',
            'kekuatan' => '10 cm x 4 m',
            'satuan' => 'Gulung',
            'harga' => 25000.00,
            'is_active' => true,
        ],
        [
            'kode_kfa' => 'KFA010',
            'nama_obat' => 'Suntik 3ml',
            'jenis' => 'Alkes',
            'bentuk_sediaan' => 'Unit',
            'kekuatan' => '3 ml',
            'satuan' => 'Unit',
            'harga' => 800.00,
            'is_active' => true,
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::DEFAULT_OBAT as $obat) {
                Obat::query()->updateOrCreate(
                    ['kode_kfa' => $obat['kode_kfa']],
                    $obat
                );
            }
        });

        $this->command?->info('Seeder obat default selesai: '.count(self::DEFAULT_OBAT).' data.');
    }
}
