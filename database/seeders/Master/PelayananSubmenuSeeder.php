<?php

namespace Database\Seeders\Master;

use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use Illuminate\Database\Seeder;

class PelayananSubmenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = AdminMenu::query()->where('kode', 'pelayanan')->first()
            ?? AdminMenu::query()->create([
                'kode' => 'pelayanan',
                'nama' => 'Pelayanan',
                'deskripsi' => 'Kelola proses pelayanan dan kunjungan pasien.',
                'icon' => 'medical_services',
                'warna' => '#0F766E',
                'route' => null,
                'urutan' => 3,
                'aktif' => true,
            ]);

        $existing = AdminSub::query()->where('kode', 'pelayanan')->first()
            ?? AdminSub::query()->where('menu_id', $menu->id)
                ->where('route', '/pelayanan')->first();

        $data = [
            'menu_id' => $menu->id,
            'kode' => 'pelayanan',
            'nama' => 'Pelayanan',
            'deskripsi' => 'Kelola proses pelayanan dan kunjungan pasien.',
            'icon' => 'medical_services',
            'route' => '/pelayanan',
            'urutan' => $existing->urutan ?? 1,
            'aktif' => true,
        ];

        if ($existing) {
            $existing->update($data);

            return;
        }

        AdminSub::query()->create($data);
    }
}
