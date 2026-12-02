<?php

namespace Database\Seeders\Master;

use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use Illuminate\Database\Seeder;

class MasterSistemBayarSubmenuSeeder extends Seeder
{
    public function run(): void
    {
        $masterMenu = AdminMenu::query()->where('kode', 'master')->first();

        if (! $masterMenu) {
            return;
        }

        $existing = AdminSub::query()
            ->where('kode', 'sistem-bayar')
            ->orWhere(fn ($query) => $query
                ->where('menu_id', $masterMenu->id)
                ->whereIn('route', ['/master/sistem-bayar', '/master/sistembayar']))
            ->first();

        $poliUrutan = (int) (AdminSub::query()
            ->where('menu_id', $masterMenu->id)
            ->where('kode', 'poli')
            ->value('urutan') ?? 0);

        $maxUrutan = (int) AdminSub::query()
            ->where('menu_id', $masterMenu->id)
            ->max('urutan');

        $nextUrutan = max($poliUrutan, $maxUrutan) + 1;

        if ($existing) {
            $existing->update([
                'menu_id' => $masterMenu->id,
                'kode' => 'sistem-bayar',
                'nama' => 'Sistem Bayar',
                'deskripsi' => $existing->deskripsi ?: 'Kelola master sistem bayar dan penjaminan klinik.',
                'icon' => $existing->icon ?: 'payments',
                'route' => '/master/sistem-bayar',
                'urutan' => $existing->urutan ?: $nextUrutan,
                'aktif' => true,
            ]);

            return;
        }

        AdminSub::query()->create([
            'menu_id' => $masterMenu->id,
            'kode' => 'sistem-bayar',
            'nama' => 'Sistem Bayar',
            'deskripsi' => 'Kelola master sistem bayar dan penjaminan klinik.',
            'icon' => 'payments',
            'route' => '/master/sistem-bayar',
            'urutan' => $nextUrutan,
            'aktif' => true,
        ]);
    }
}
