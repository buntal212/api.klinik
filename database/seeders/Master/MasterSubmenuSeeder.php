<?php

namespace Database\Seeders\Master;

use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use Illuminate\Database\Seeder;

class MasterSubmenuSeeder extends Seeder
{
    public function run(): void
    {
        $masterMenu = AdminMenu::query()->where('kode', 'master')->first();

        if (! $masterMenu) {
            AdminMenu::query()
                ->where('urutan', '>=', 2)
                ->increment('urutan');

            $masterMenu = AdminMenu::query()->create([
                'kode' => 'master',
                'nama' => 'Master',
                'deskripsi' => 'Kelola data master klinik.',
                'icon' => 'folder_open',
                'warna' => '#0F766E',
                'route' => null,
                'urutan' => 2,
                'aktif' => true,
            ]);
        }

        $submenus = [
            ['pegawai', 'Pegawai', 'Kelola data dan dokumen pegawai klinik.', 'badge', '/master/pegawai'],
            ['profesi', 'Profesi', 'Kelola master profesi pegawai.', 'medical_information', '/master/profesi'],
            ['jabatan', 'Jabatan', 'Kelola master jabatan pegawai.', 'work', '/master/jabatan'],
            ['unit-kerja', 'Unit Kerja', 'Kelola master unit kerja.', 'business', '/master/unit-kerja'],
            ['status-kepegawaian', 'Status Kepegawaian', 'Kelola status kepegawaian.', 'assignment_ind', '/master/status-kepegawaian'],
            ['pendidikan', 'Pendidikan', 'Kelola master pendidikan pegawai.', 'school', '/master/pendidikan'],
        ];

        $targetCodes = array_column($submenus, 0);
        $hasAnyTarget = AdminSub::query()
            ->where('menu_id', $masterMenu->id)
            ->whereIn('kode', $targetCodes)
            ->exists();

        if (! $hasAnyTarget) {
            AdminSub::query()
                ->where('menu_id', $masterMenu->id)
                ->whereNotIn('kode', $targetCodes)
                ->where('urutan', '<=', count($submenus))
                ->increment('urutan', count($submenus));
        }

        foreach ($submenus as $index => [$kode, $nama, $deskripsi, $icon, $route]) {
            AdminSub::query()->firstOrCreate(
                ['kode' => $kode],
                [
                    'menu_id' => $masterMenu->id,
                    'nama' => $nama,
                    'deskripsi' => $deskripsi,
                    'icon' => $icon,
                    'route' => $route,
                    'urutan' => $index + 1,
                    'aktif' => true,
                ]
            );
        }
    }
}
