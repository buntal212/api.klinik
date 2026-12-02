<?php

use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use App\Models\User;
use Database\Seeders\Pengaturan\AdminMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('menu endpoint returns only active menus and ordered active submenus', function () {
    Sanctum::actingAs(User::factory()->create());

    $dashboard = AdminMenu::query()->create([
        'kode' => 'dashboard',
        'nama' => 'Dashboard',
        'deskripsi' => 'Ringkasan klinik.',
        'icon' => 'dashboard',
        'warna' => '#195EAA',
        'route' => '/dashboard',
        'urutan' => 1,
        'aktif' => true,
    ]);
    $pendaftaran = AdminMenu::query()->create([
        'kode' => 'pendaftaran',
        'nama' => 'Pendaftaran',
        'deskripsi' => 'Kelola pasien.',
        'icon' => 'person_add',
        'warna' => '#2563EB',
        'route' => null,
        'urutan' => 2,
        'aktif' => true,
    ]);
    AdminMenu::query()->create([
        'kode' => 'nonaktif',
        'nama' => 'Menu Nonaktif',
        'deskripsi' => 'Tidak ditampilkan.',
        'icon' => 'block',
        'warna' => '#475569',
        'route' => null,
        'urutan' => 3,
        'aktif' => false,
    ]);
    AdminSub::query()->create([
        'menu_id' => $pendaftaran->id,
        'kode' => 'registrasi-kunjungan',
        'nama' => 'Registrasi Kunjungan',
        'icon' => 'how_to_reg',
        'route' => '/pendaftaran/registrasi-kunjungan',
        'urutan' => 2,
        'aktif' => true,
    ]);
    AdminSub::query()->create([
        'menu_id' => $pendaftaran->id,
        'kode' => 'master-pasien',
        'nama' => 'Master Pasien',
        'icon' => 'groups',
        'route' => '/pendaftaran/master-pasien',
        'urutan' => 1,
        'aktif' => true,
    ]);
    AdminSub::query()->create([
        'menu_id' => $pendaftaran->id,
        'kode' => 'sub-nonaktif',
        'nama' => 'Submenu Nonaktif',
        'icon' => 'block',
        'route' => '/pendaftaran/nonaktif',
        'urutan' => 3,
        'aktif' => false,
    ]);

    $this->getJson('/api/v1/admin/menus')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $dashboard->id)
        ->assertJsonPath('data.1.id', $pendaftaran->id)
        ->assertJsonPath('data.1.submenus.0.kode', 'master-pasien')
        ->assertJsonPath('data.1.submenus.1.kode', 'registrasi-kunjungan')
        ->assertJsonMissing(['kode' => 'nonaktif'])
        ->assertJsonMissing(['kode' => 'sub-nonaktif']);
});

test('menu endpoint requires authentication', function () {
    $this->getJson('/api/v1/admin/menus')
        ->assertUnauthorized();
});

test('menu and submenu models maintain hasMany and belongsTo relationships', function () {
    $menu = AdminMenu::query()->create([
        'kode' => 'pendaftaran',
        'nama' => 'Pendaftaran',
        'deskripsi' => 'Kelola pasien.',
        'icon' => 'person_add',
        'warna' => '#2563EB',
        'route' => null,
        'urutan' => 1,
        'aktif' => true,
    ]);
    $sub = AdminSub::query()->create([
        'menu_id' => $menu->id,
        'kode' => 'master-pasien',
        'nama' => 'Master Pasien',
        'icon' => 'groups',
        'route' => '/pendaftaran/master-pasien',
        'urutan' => 1,
        'aktif' => true,
    ]);

    expect($menu->subs)->toHaveCount(1)
        ->and($menu->subs->first()->is($sub))->toBeTrue()
        ->and($sub->menu->is($menu))->toBeTrue();
});

test('menu seeder creates all initial menus and is idempotent without overwriting changes', function () {
    $this->seed(AdminMenuSeeder::class);

    expect(AdminMenu::query()->count())->toBe(13)
        ->and(AdminSub::query()->count())->toBe(38);

    expect(AdminMenu::query()
        ->orderBy('urutan')
        ->orderBy('id')
        ->limit(3)
        ->pluck('kode')
        ->all())->toBe(['dashboard', 'master', 'pendaftaran']);

    $farmasi = AdminMenu::query()->where('kode', 'farmasi')->firstOrFail();
    $farmasi->update([
        'nama' => 'Farmasi Klinik',
        'aktif' => false,
    ]);

    $masterObat = AdminSub::query()->where('kode', 'master-obat')->firstOrFail();
    $masterObat->update([
        'nama' => 'Katalog Obat',
        'urutan' => 99,
    ]);

    $this->seed(AdminMenuSeeder::class);

    expect(AdminMenu::query()->count())->toBe(13)
        ->and(AdminSub::query()->count())->toBe(38)
        ->and($farmasi->fresh()->nama)->toBe('Farmasi Klinik')
        ->and($farmasi->fresh()->aktif)->toBeFalse()
        ->and($masterObat->fresh()->nama)->toBe('Katalog Obat')
        ->and($masterObat->fresh()->urutan)->toBe(99);
});

test('menu seeder inserts Master after Dashboard when menus already exist', function () {
    AdminMenu::query()->create([
        'kode' => 'dashboard',
        'nama' => 'Dashboard',
        'deskripsi' => 'Ringkasan klinik.',
        'icon' => 'dashboard',
        'warna' => '#195EAA',
        'route' => '/dashboard',
        'urutan' => 1,
        'aktif' => true,
    ]);
    AdminMenu::query()->create([
        'kode' => 'pendaftaran',
        'nama' => 'Pendaftaran',
        'deskripsi' => 'Kelola pasien.',
        'icon' => 'person_add',
        'warna' => '#2563EB',
        'route' => null,
        'urutan' => 2,
        'aktif' => true,
    ]);

    $this->seed(AdminMenuSeeder::class);

    expect(AdminMenu::query()
        ->orderBy('urutan')
        ->orderBy('id')
        ->limit(3)
        ->pluck('kode')
        ->all())->toBe(['dashboard', 'master', 'pendaftaran']);
});

test('menu endpoint avoids N+1 queries across seeded menus', function () {
    $this->seed(AdminMenuSeeder::class);
    Sanctum::actingAs(User::factory()->create());

    DB::flushQueryLog();
    DB::enableQueryLog();

    $response = $this->getJson('/api/v1/admin/menus');
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertJsonCount(13, 'data');

    expect(count($queries))->toBeLessThanOrEqual(2);
});
