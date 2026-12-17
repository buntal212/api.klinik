<?php

namespace Database\Seeders\Master;

use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use Illuminate\Database\Seeder;

class MasterMedisSubmenuSeeder extends Seeder
{
    public function run(): void
    {
        $masterMenu = AdminMenu::query()->where('kode', 'master')->first();

        if (! $masterMenu) {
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
            ['diagnosa', 'Diagnosa (ICD-10)', 'Kelola master diagnosa ICD-10.', 'local_hospital', '/master/diagnosa'],
            ['tindakan', 'Tindakan (ICD-9-CM)', 'Kelola master tindakan ICD-9-CM.', 'healing', '/master/tindakan'],
            ['obat', 'Obat (KFA)', 'Kelola master obat dan alkes KFA.', 'medication', '/master/obat'],
            ['tarif', 'Tarif', 'Kelola master tarif layanan.', 'attach_money', '/master/tarif'],
        ];

        $targetCodes = array_column($submenus, 0);
        $hasAnyTarget = AdminSub::query()
            ->where('menu_id', $masterMenu->id)
            ->whereIn('kode', $targetCodes)
            ->exists();

        if (! $hasAnyTarget) {
            $maxUrutan = AdminSub::query()
                ->where('menu_id', $masterMenu->id)
                ->max('urutan') ?? 0;

            AdminSub::query()
                ->where('menu_id', $masterMenu->id)
                ->where('urutan', '>', $maxUrutan - count($submenus))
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
                    'urutan' => $index + 20, // After existing submenus
                    'aktif' => true,
                ]
            );
        }
    }
}
