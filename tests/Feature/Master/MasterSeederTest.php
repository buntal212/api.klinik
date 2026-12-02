<?php

use App\Models\Master\Jabatan;
use App\Models\Master\Pendidikan;
use App\Models\Master\Profesi;
use App\Models\Master\StatusKepegawaian;
use App\Models\Master\UnitKerja;
use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use Database\Seeders\Master\MasterKepegawaianSeeder;
use Database\Seeders\Master\MasterSubmenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('master submenu seeder locates master menu by kode, preserves poli, and is idempotent', function () {
    $master = AdminMenu::query()->create([
        'kode' => 'master',
        'nama' => 'Master',
        'deskripsi' => 'Kelola data master klinik.',
        'icon' => 'folder_open',
        'warna' => '#0F766E',
        'route' => null,
        'urutan' => 2,
        'aktif' => true,
    ]);

    $poli = AdminSub::query()->create([
        'menu_id' => $master->id,
        'kode' => 'poli',
        'nama' => 'Poli',
        'deskripsi' => 'Master poli klinik.',
        'icon' => 'local_hospital',
        'route' => '/master/poli',
        'urutan' => 1,
        'aktif' => true,
    ]);

    $this->seed(MasterSubmenuSeeder::class);

    $subs = AdminSub::query()
        ->where('menu_id', $master->id)
        ->orderBy('urutan')
        ->orderBy('id')
        ->get();

    expect($subs)->toHaveCount(7)
        ->and($subs->take(6)->pluck('kode')->all())->toBe([
            'pegawai',
            'profesi',
            'jabatan',
            'unit-kerja',
            'status-kepegawaian',
            'pendidikan',
        ])
        ->and($subs->last()->kode)->toBe('poli')
        ->and($poli->fresh()->urutan)->toBe(7);

    // Customizing a seeded submenu must not be overwritten on subsequent runs
    $pegawaiSub = AdminSub::query()->where('kode', 'pegawai')->firstOrFail();
    $pegawaiSub->update(['nama' => 'SDM Pegawai']);

    $this->seed(MasterSubmenuSeeder::class);

    expect(AdminSub::query()->where('menu_id', $master->id)->count())->toBe(7)
        ->and($pegawaiSub->fresh()->nama)->toBe('SDM Pegawai');
});

test('master kepegawaian seeder seeds all supporting masters idempotently', function () {
    $this->seed(MasterKepegawaianSeeder::class);

    $counts = [
        Profesi::query()->count(),
        Jabatan::query()->count(),
        UnitKerja::query()->count(),
        StatusKepegawaian::query()->count(),
        Pendidikan::query()->count(),
    ];

    expect(min($counts))->toBeGreaterThan(0);

    $this->seed(MasterKepegawaianSeeder::class);

    expect([
        Profesi::query()->count(),
        Jabatan::query()->count(),
        UnitKerja::query()->count(),
        StatusKepegawaian::query()->count(),
        Pendidikan::query()->count(),
    ])->toBe($counts);
});
