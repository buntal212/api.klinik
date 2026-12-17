<?php

namespace Database\Seeders\Master;

use App\Models\Master\Tarif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TarifSeeder extends Seeder
{
    /** @var list<array<string, mixed>> */
    private const DEFAULT_TARIF = [
        // Tindakan
        [
            'kode_tarif' => 'TAR001',
            'nama_tarif' => 'Konsultasi Umum',
            'jenis' => 'Tindakan',
            'tindakan_id' => null,
            'harga' => 75000.00,
            'keterangan' => 'Konsultasi dokter umum per kunjungan',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR002',
            'nama_tarif' => 'Konsultasi Spesialis',
            'jenis' => 'Tindakan',
            'tindakan_id' => null,
            'harga' => 150000.00,
            'keterangan' => 'Konsultasi dokter spesialis per kunjungan',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR003',
            'nama_tarif' => 'Pemeriksaan Fisik Lengkap',
            'jenis' => 'Tindakan',
            'tindakan_id' => null,
            'harga' => 100000.00,
            'keterangan' => 'Pemeriksaan fisik komprehensif',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR004',
            'nama_tarif' => 'Suntik IM/IV/SC',
            'jenis' => 'Tindakan',
            'tindakan_id' => null,
            'harga' => 25000.00,
            'keterangan' => 'Pemberian suntikan intramuskular/intravena/subkutan',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR005',
            'nama_tarif' => 'Infus',
            'jenis' => 'Tindakan',
            'tindakan_id' => null,
            'harga' => 50000.00,
            'keterangan' => 'Pasang infus termasuk pemasangan kanul',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR006',
            'nama_tarif' => 'Pemasangan Kateter Urin',
            'jenis' => 'Tindakan',
            'tindakan_id' => null,
            'harga' => 75000.00,
            'keterangan' => 'Pemasangan kateter Foley',
            'is_active' => true,
        ],
        // Obat
        [
            'kode_tarif' => 'TAR007',
            'nama_tarif' => 'Paracetamol 500mg (per tablet)',
            'jenis' => 'Obat',
            'tindakan_id' => null,
            'harga' => 1500.00,
            'keterangan' => 'Obat pereda nyeri dan demam',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR008',
            'nama_tarif' => 'Amoxicillin 500mg (per kapsul)',
            'jenis' => 'Obat',
            'tindakan_id' => null,
            'harga' => 3500.00,
            'keterangan' => 'Antibiotik golongan penicillin',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR009',
            'nama_tarif' => 'Vitamin C 500mg (per tablet)',
            'jenis' => 'Obat',
            'tindakan_id' => null,
            'harga' => 2000.00,
            'keterangan' => 'Suplemen vitamin C',
            'is_active' => true,
        ],
        // Kamar
        [
            'kode_tarif' => 'TAR010',
            'nama_tarif' => 'Kelas III (per hari)',
            'jenis' => 'Kamar',
            'tindakan_id' => null,
            'harga' => 250000.00,
            'keterangan' => 'Rawat inap kelas III per hari',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR011',
            'nama_tarif' => 'Kelas II (per hari)',
            'jenis' => 'Kamar',
            'tindakan_id' => null,
            'harga' => 500000.00,
            'keterangan' => 'Rawat inap kelas II per hari',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR012',
            'nama_tarif' => 'Kelas I (per hari)',
            'jenis' => 'Kamar',
            'tindakan_id' => null,
            'harga' => 1000000.00,
            'keterangan' => 'Rawat inap kelas I per hari',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR013',
            'nama_tarif' => 'VIP (per hari)',
            'jenis' => 'Kamar',
            'tindakan_id' => null,
            'harga' => 2000000.00,
            'keterangan' => 'Rawat inap VIP per hari',
            'is_active' => true,
        ],
        // Administrasi
        [
            'kode_tarif' => 'TAR014',
            'nama_tarif' => 'Administrasi Pendaftaran',
            'jenis' => 'Administrasi',
            'tindakan_id' => null,
            'harga' => 25000.00,
            'keterangan' => 'Biaya administrasi pendaftaran pasien baru',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR015',
            'nama_tarif' => 'Administrasi Rawat Jalan',
            'jenis' => 'Administrasi',
            'tindakan_id' => null,
            'harga' => 15000.00,
            'keterangan' => 'Biaya administrasi per kunjungan rawat jalan',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR016',
            'nama_tarif' => 'Administrasi Rawat Inap',
            'jenis' => 'Administrasi',
            'tindakan_id' => null,
            'harga' => 50000.00,
            'keterangan' => 'Biaya administrasi per hari rawat inap',
            'is_active' => true,
        ],
        // Laboratorium
        [
            'kode_tarif' => 'TAR017',
            'nama_tarif' => 'Darah Lengkap (Hematologi)',
            'jenis' => 'Laboratorium',
            'tindakan_id' => null,
            'harga' => 50000.00,
            'keterangan' => 'Pemeriksaan darah lengkap (Hb, Leukosit, Eritrosit, Trombosit, Hct, MCV, MCH, MCHC, Differensial)',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR018',
            'nama_tarif' => 'Gula Darah Puasa',
            'jenis' => 'Laboratorium',
            'tindakan_id' => null,
            'harga' => 30000.00,
            'keterangan' => 'Pemeriksaan gula darah puasa',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR019',
            'nama_tarif' => 'Profil Lipid',
            'jenis' => 'Laboratorium',
            'tindakan_id' => null,
            'harga' => 120000.00,
            'keterangan' => 'Total Cholesterol, Trigliserida, HDL, LDL',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR020',
            'nama_tarif' => 'Fungsi Ginjal (Ureum, Kreatinin)',
            'jenis' => 'Laboratorium',
            'tindakan_id' => null,
            'harga' => 60000.00,
            'keterangan' => 'Pemeriksaan fungsi ginjal',
            'is_active' => true,
        ],
        // Radiologi
        [
            'kode_tarif' => 'TAR021',
            'nama_tarif' => 'Rontgen Thoraks PA',
            'jenis' => 'Radiologi',
            'tindakan_id' => null,
            'harga' => 100000.00,
            'keterangan' => 'Rontgen thoraks posteroanterior',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR022',
            'nama_tarif' => 'USG Abdomen Lengkap',
            'jenis' => 'Radiologi',
            'tindakan_id' => null,
            'harga' => 250000.00,
            'keterangan' => 'Ultrasonografi abdomen lengkap',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR023',
            'nama_tarif' => 'EKG 12 Lead',
            'jenis' => 'Radiologi',
            'tindakan_id' => null,
            'harga' => 75000.00,
            'keterangan' => 'Elektrokardiografi 12 lead',
            'is_active' => true,
        ],
        // Lainnya
        [
            'kode_tarif' => 'TAR024',
            'nama_tarif' => 'Biaya Operasi Kecil',
            'jenis' => 'Lainnya',
            'tindakan_id' => null,
            'harga' => 500000.00,
            'keterangan' => 'Tindakan operasi kecil (incision drainage, sutur luka, dll)',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR025',
            'nama_tarif' => 'Biaya Operasi Sedang',
            'jenis' => 'Lainnya',
            'tindakan_id' => null,
            'harga' => 2000000.00,
            'keterangan' => 'Tindakan operasi sedang',
            'is_active' => true,
        ],
        [
            'kode_tarif' => 'TAR026',
            'nama_tarif' => 'Biaya Operasi Besar',
            'jenis' => 'Lainnya',
            'tindakan_id' => null,
            'harga' => 5000000.00,
            'keterangan' => 'Tindakan operasi besar',
            'is_active' => true,
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::DEFAULT_TARIF as $tarif) {
                Tarif::query()->updateOrCreate(
                    ['kode_tarif' => $tarif['kode_tarif']],
                    $tarif
                );
            }
        });

        $this->command?->info('Seeder tarif default selesai: '.count(self::DEFAULT_TARIF).' data.');
    }
}
