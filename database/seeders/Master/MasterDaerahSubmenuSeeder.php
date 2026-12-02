<?php

namespace Database\Seeders\Master;

use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use Illuminate\Database\Seeder;

class MasterDaerahSubmenuSeeder extends Seeder
{
    public function run(): void
    {
        $masterMenu = AdminMenu::query()->where('kode', 'master')->first();

        if (! $masterMenu) {
            return;
        }

        $existing = AdminSub::query()
            ->where('kode', 'daerah')
            ->orWhere(fn ($query) => $query
                ->where('menu_id', $masterMenu->id)
                ->where('route', '/master/daerah'))
            ->first();

        $nextUrutan = ((int) AdminSub::query()
            ->where('menu_id', $masterMenu->id)
            ->max('urutan')) + 1;

        if ($existing) {
            $existing->update([
                'menu_id' => $masterMenu->id,
                'kode' => 'daerah',
                'nama' => 'Daerah',
                'deskripsi' => $existing->deskripsi ?: 'Referensi wilayah administratif Indonesia.',
                'icon' => $existing->icon ?: 'map',
                'route' => '/master/daerah',
                'urutan' => $existing->urutan ?: $nextUrutan,
                'aktif' => true,
            ]);

            return;
        }

        AdminSub::query()->create([
            'menu_id' => $masterMenu->id,
            'kode' => 'daerah',
            'nama' => 'Daerah',
            'deskripsi' => 'Referensi wilayah administratif Indonesia.',
            'icon' => 'map',
            'route' => '/master/daerah',
            'urutan' => $nextUrutan,
            'aktif' => true,
        ]);
    }
}
