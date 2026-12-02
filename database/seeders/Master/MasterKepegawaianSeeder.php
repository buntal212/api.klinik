<?php

namespace Database\Seeders\Master;

use App\Models\Master\Jabatan;
use App\Models\Master\Pendidikan;
use App\Models\Master\Profesi;
use App\Models\Master\StatusKepegawaian;
use App\Models\Master\UnitKerja;
use Illuminate\Database\Seeder;

class MasterKepegawaianSeeder extends Seeder
{
    public function run(): void
    {
        $datasets = [
            Profesi::class => [
                ['DR-SP', 'Dokter Spesialis'],
                ['DR-UM', 'Dokter Umum'],
                ['DRG', 'Dokter Gigi'],
                ['PRW', 'Perawat'],
                ['BDN', 'Bidan'],
                ['APT', 'Apoteker'],
                ['TTK', 'Tenaga Teknis Kefarmasian'],
                ['ATLM', 'Ahli Teknologi Laboratorium Medik'],
                ['PMIK', 'Perekam Medis dan Informasi Kesehatan'],
            ],
            Jabatan::class => [
                ['DIR', 'Kepala Klinik'],
                ['KORD-MED', 'Koordinator Pelayanan Medis'],
                ['KORD-KEP', 'Koordinator Keperawatan'],
                ['DOK-PJ', 'Dokter Penanggung Jawab'],
                ['STAF-MED', 'Staf Medis'],
                ['STAF-ADM', 'Staf Administrasi'],
                ['KASIR', 'Petugas Kasir'],
            ],
            UnitKerja::class => [
                ['POLI-SP', 'Poliklinik Spesialis'],
                ['POLI-UM', 'Poliklinik Umum'],
                ['TINDAKAN', 'Ruang Tindakan'],
                ['FARMASI', 'Instalasi Farmasi'],
                ['LAB', 'Laboratorium'],
                ['RM', 'Rekam Medis & Pendaftaran'],
                ['KEUANGAN', 'Keuangan & Kasir'],
                ['MANAJEMEN', 'Manajemen'],
            ],
            StatusKepegawaian::class => [
                ['TETAP', 'Pegawai Tetap'],
                ['KONTRAK', 'Pegawai Kontrak'],
                ['MITRA', 'Dokter Mitra'],
                ['HONORER', 'Honorer / Part-Time'],
                ['MAGANG', 'Magang / Internship'],
            ],
            Pendidikan::class => [
                ['SMA', 'SMA / Sederajat'],
                ['D3', 'Diploma III (D3)'],
                ['D4', 'Diploma IV (D4)'],
                ['S1', 'Sarjana (S1)'],
                ['PROF', 'Profesi'],
                ['S2', 'Magister / Spesialis (S2/Sp.1)'],
                ['S3', 'Doktor / Subspesialis (S3/Sp.2)'],
            ],
        ];

        foreach ($datasets as $modelClass => $items) {
            foreach ($items as [$kode, $nama]) {
                $modelClass::query()->firstOrCreate(
                    ['kode' => $kode],
                    ['nama' => $nama, 'is_active' => true]
                );
            }
        }
    }
}
