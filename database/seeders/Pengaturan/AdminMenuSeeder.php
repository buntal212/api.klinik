<?php

namespace Database\Seeders\Pengaturan;

use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use Illuminate\Database\Seeder;

class AdminMenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! AdminMenu::query()->where('kode', 'master')->exists()) {
            AdminMenu::query()
                ->where('urutan', '>=', 2)
                ->increment('urutan');
        }

        $menus = [
            ['dashboard', 'Dashboard', 'Ringkasan operasional klinik.', 'dashboard', '#195EAA', '/dashboard', []],
            ['master', 'Master', 'Kelola data master klinik.', 'folder_open', '#0F766E', null, [
                ['pegawai', 'Pegawai', 'Kelola data pegawai klinik.', 'badge', '/master/pegawai'],
                ['profesi', 'Profesi', 'Kelola master profesi pegawai.', 'medical_information', '/master/profesi'],
                ['jabatan', 'Jabatan', 'Kelola master jabatan pegawai.', 'work', '/master/jabatan'],
                ['unit-kerja', 'Unit Kerja', 'Kelola master unit kerja.', 'business', '/master/unit-kerja'],
                ['status-kepegawaian', 'Status Kepegawaian', 'Kelola status kepegawaian.', 'assignment_ind', '/master/status-kepegawaian'],
                ['pendidikan', 'Pendidikan', 'Kelola master pendidikan pegawai.', 'school', '/master/pendidikan'],
            ]],
            ['pendaftaran', 'Pendaftaran', 'Kelola data pasien dan kunjungan.', 'person_add', '#2563EB', null, [
                ['master-pasien', 'Master Pasien', 'Data dasar pasien.', 'groups', '/pendaftaran/master-pasien'],
                ['registrasi-kunjungan', 'Registrasi Kunjungan', 'Pendaftaran kunjungan pasien.', 'how_to_reg', '/pendaftaran/registrasi-kunjungan'],
                ['riwayat-pendaftaran', 'Riwayat Pendaftaran', 'Riwayat registrasi pasien.', 'history', '/pendaftaran/riwayat'],
            ]],
            ['antrean', 'Antrean', 'Pantau dan kelola alur antrean.', 'confirmation_number', '#0891B2', null, [
                ['antrean-pendaftaran', 'Antrean Pendaftaran', null, 'format_list_numbered', '/antrean/pendaftaran'],
                ['antrean-poliklinik', 'Antrean Poliklinik', null, 'groups', '/antrean/poliklinik'],
                ['display-antrean', 'Display Antrean', null, 'tv', '/antrean/display'],
            ]],
            ['pelayanan-dokter', 'Pelayanan Dokter', 'Dukungan pelayanan dan pemeriksaan dokter.', 'stethoscope', '#0F766E', null, [
                ['daftar-pasien', 'Daftar Pasien', null, 'list_alt', '/pelayanan-dokter/daftar-pasien'],
                ['pemeriksaan-pasien', 'Pemeriksaan Pasien', null, 'medical_services', '/pelayanan-dokter/pemeriksaan'],
                ['riwayat-pelayanan', 'Riwayat Pelayanan', null, 'history_edu', '/pelayanan-dokter/riwayat'],
            ]],
            ['keperawatan', 'Keperawatan', 'Pencatatan asuhan dan asesmen keperawatan.', 'health_and_safety', '#16A34A', null, [
                ['asesmen-awal', 'Asesmen Awal', null, 'assignment', '/keperawatan/asesmen-awal'],
                ['asuhan-keperawatan', 'Asuhan Keperawatan', null, 'volunteer_activism', '/keperawatan/asuhan'],
            ]],
            ['rekam-medis', 'Rekam Medis', 'Akses catatan dan ringkasan medis pasien.', 'folder_shared', '#7C3AED', null, [
                ['riwayat-rekam-medis', 'Riwayat Rekam Medis', null, 'history', '/rekam-medis/riwayat'],
                ['resume-medis', 'Resume Medis', null, 'description', '/rekam-medis/resume'],
            ]],
            ['farmasi', 'Farmasi', 'Pelayanan resep dan pengelolaan obat.', 'medication', '#DB2777', null, [
                ['pelayanan-resep', 'Pelayanan Resep', null, 'receipt_long', '/farmasi/resep'],
                ['master-obat', 'Master Obat', null, 'inventory_2', '/farmasi/master-obat'],
                ['stok-obat', 'Stok Obat', null, 'warehouse', '/farmasi/stok-obat'],
                ['mutasi-obat', 'Mutasi Obat', null, 'swap_horiz', '/farmasi/mutasi-obat'],
            ]],
            ['laboratorium', 'Laboratorium', 'Permintaan dan hasil pemeriksaan laboratorium.', 'science', '#CA8A04', null, [
                ['permintaan-pemeriksaan', 'Permintaan Pemeriksaan', null, 'biotech', '/laboratorium/permintaan'],
                ['hasil-pemeriksaan', 'Hasil Pemeriksaan', null, 'fact_check', '/laboratorium/hasil'],
            ]],
            ['kasir', 'Kasir', 'Tagihan dan pembayaran pasien.', 'point_of_sale', '#EA580C', null, [
                ['tagihan-pasien', 'Tagihan Pasien', null, 'request_quote', '/kasir/tagihan'],
                ['pembayaran', 'Pembayaran', null, 'payments', '/kasir/pembayaran'],
                ['riwayat-pembayaran', 'Riwayat Pembayaran', null, 'receipt', '/kasir/riwayat'],
            ]],
            ['inventori', 'Inventori', 'Persediaan dan penerimaan barang klinik.', 'inventory', '#4F46E5', null, [
                ['master-barang', 'Master Barang', null, 'category', '/inventori/master-barang'],
                ['penerimaan-barang', 'Penerimaan Barang', null, 'move_to_inbox', '/inventori/penerimaan'],
                ['persediaan-barang', 'Persediaan Barang', null, 'inventory_2', '/inventori/persediaan'],
            ]],
            ['laporan', 'Laporan', 'Laporan operasional dan keuangan klinik.', 'bar_chart', '#0284C7', null, [
                ['laporan-kunjungan', 'Laporan Kunjungan', null, 'summarize', '/laporan/kunjungan'],
                ['laporan-pelayanan', 'Laporan Pelayanan', null, 'analytics', '/laporan/pelayanan'],
                ['laporan-keuangan', 'Laporan Keuangan', null, 'account_balance_wallet', '/laporan/keuangan'],
            ]],
            ['pengaturan', 'Pengaturan', 'Konfigurasi klinik dan akses pengguna.', 'settings', '#475569', null, [
                ['identitas-klinik', 'Identitas Klinik', null, 'business', '/pengaturan/identitas-klinik'],
                ['manajemen-menu', 'Manajemen Menu', null, 'menu_open', '/pengaturan/menu'],
                ['manajemen-pengguna', 'Manajemen Pengguna', null, 'manage_accounts', '/pengaturan/pengguna'],
                ['role-permission', 'Role & Permission', null, 'admin_panel_settings', '/pengaturan/role-permission'],
            ]],
        ];

        foreach ($menus as $menuIndex => [$kode, $nama, $deskripsi, $icon, $warna, $route, $submenus]) {
            $menu = AdminMenu::query()->firstOrCreate(['kode' => $kode], [
                'nama' => $nama,
                'deskripsi' => $deskripsi,
                'icon' => $icon,
                'warna' => $warna,
                'route' => $route,
                'urutan' => $menuIndex + 1,
                'aktif' => true,
            ]);

            foreach ($submenus as $subIndex => [$subKode, $subNama, $subDeskripsi, $subIcon, $subRoute]) {
                AdminSub::query()->firstOrCreate(['kode' => $subKode], [
                    'menu_id' => $menu->id,
                    'nama' => $subNama,
                    'deskripsi' => $subDeskripsi,
                    'icon' => $subIcon,
                    'route' => $subRoute,
                    'urutan' => $subIndex + 1,
                    'aktif' => true,
                ]);
            }
        }
    }
}
