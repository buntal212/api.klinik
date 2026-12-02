<?php

namespace Database\Seeders\Master;

use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use Illuminate\Database\Seeder;

class MasterPoliSubmenuSeeder extends Seeder
{
    public function run(): void
    {
        $masterMenu = AdminMenu::query()->where('kode', 'master')->first();

        if (! $masterMenu) {
            return;
        }

        $existing = AdminSub::query()
            ->where('kode', 'poli')
            ->orWhere(fn ($query) => $query
                ->where('menu_id', $masterMenu->id)
                ->where('route', '/master/poli'))
            ->first();

        $nextUrutan = ((int) AdminSub::query()
            ->where('menu_id', $masterMenu->id)
            ->max('urutan')) + 1;

        if ($existing) {
            $existing->update([
                'menu_id' => $masterMenu->id,
                'kode' => 'poli',
                'nama' => 'Poli',
                'deskripsi' => $existing->deskripsi ?: 'Kelola master data poliklinik.',
                'icon' => $existing->icon ?: 'local_hospital',
                'route' => '/master/poli',
                'urutan' => $existing->urutan ?: $nextUrutan,
                'aktif' => true,
            ]);

            return;
        }

        AdminSub::query()->create([
            'menu_id' => $masterMenu->id,
            'kode' => 'poli',
            'nama' => 'Poli',
            'deskripsi' => 'Kelola master data poliklinik.',
            'icon' => 'local_hospital',
            'route' => '/master/poli',
            'urutan' => $nextUrutan,
            'aktif' => true,
        ]);
    }
}
