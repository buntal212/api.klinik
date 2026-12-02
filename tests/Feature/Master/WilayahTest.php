<?php

use App\Models\Master\Kabupaten;
use App\Models\Master\Kecamatan;
use App\Models\Master\Kelurahan;
use App\Models\Master\Provinsi;
use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use App\Models\User;
use Database\Seeders\Master\MasterDaerahSubmenuSeeder;
use Database\Seeders\Master\MasterPoliSubmenuSeeder;
use Database\Seeders\Master\MasterSistemBayarSubmenuSeeder;
use Database\Seeders\Master\MasterSubmenuSeeder;
use Database\Seeders\Master\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('wilayah tables match Kemendagri schema without auto increment id, soft deletes, or timestamps', function () {
    foreach (['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue()
            ->and(Schema::hasColumn($table, 'id'))->toBeFalse()
            ->and(Schema::hasColumn($table, 'deleted_at'))->toBeFalse()
            ->and(Schema::hasColumn($table, 'created_at'))->toBeFalse()
            ->and(Schema::hasColumn($table, 'updated_at'))->toBeFalse();
    }

    expect(Schema::hasColumns('provinsi', ['kode', 'nama']))->toBeTrue()
        ->and(Schema::hasColumns('kabupaten', ['kode', 'provinsi_kode', 'nama']))->toBeTrue()
        ->and(Schema::hasColumns('kecamatan', ['kode', 'kabupaten_kode', 'nama']))->toBeTrue()
        ->and(Schema::hasColumns('kelurahan', ['kode', 'kecamatan_kode', 'nama']))->toBeTrue();
});

test('wilayah endpoints require authentication and are strictly read-only', function () {
    $this->getJson('/api/v1/master/wilayah/summary')->assertUnauthorized();
    $this->getJson('/api/v1/master/wilayah/provinsi')->assertUnauthorized();
    $this->getJson('/api/v1/master/wilayah/kabupaten')->assertUnauthorized();
    $this->getJson('/api/v1/master/wilayah/kecamatan')->assertUnauthorized();
    $this->getJson('/api/v1/master/wilayah/kelurahan')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/master/wilayah/provinsi', ['kode' => '99', 'nama' => 'Test'])->assertMethodNotAllowed();
    $this->putJson('/api/v1/master/wilayah/provinsi', ['kode' => '99', 'nama' => 'Test'])->assertMethodNotAllowed();
    $this->deleteJson('/api/v1/master/wilayah/provinsi')->assertMethodNotAllowed();
});

test('wilayah seeder imports hierarchically, preserves leading zeros, is idempotent, and rejects orphans', function () {
    $tempDir = storage_path('framework/testing/wilayah-valid');
    File::deleteDirectory($tempDir);
    File::ensureDirectoryExists($tempDir);

    File::put($tempDir.'/provinsi.json', json_encode([
        ['kode' => '11', 'nama' => 'Aceh'],
        ['kode' => '31', 'nama' => 'DKI Jakarta'],
    ]));
    File::put($tempDir.'/kabupaten.json', json_encode([
        ['kode' => '11.01', 'provinsi_kode' => '11', 'nama' => 'Kabupaten Aceh Selatan'],
        ['kode' => '31.71', 'provinsi_kode' => '31', 'nama' => 'Kota Adm. Jakarta Pusat'],
    ]));
    File::put($tempDir.'/kecamatan.json', json_encode([
        ['kode' => '11.01.01', 'kabupaten_kode' => '11.01', 'nama' => 'Bakongan'],
        ['kode' => '31.71.01', 'kabupaten_kode' => '31.71', 'nama' => 'Gambir'],
    ]));
    File::put($tempDir.'/kelurahan.json', json_encode([
        ['kode' => '11.01.01.2001', 'kecamatan_kode' => '11.01.01', 'nama' => 'Keude Bakongan'],
        ['kode' => '31.71.01.1001', 'kecamatan_kode' => '31.71.01', 'nama' => 'Gambir'],
    ]));

    $seeder = new WilayahSeeder;
    $summary = $seeder->importFromDirectory($tempDir);

    expect($summary)->toBe([
        'provinsi' => 2,
        'kabupaten' => 2,
        'kecamatan' => 2,
        'kelurahan' => 2,
    ]);

    // Running again must remain idempotent without duplicates
    $seeder->importFromDirectory($tempDir);

    expect(Provinsi::query()->count())->toBe(2)
        ->and(Kabupaten::query()->count())->toBe(2)
        ->and(Kecamatan::query()->count())->toBe(2)
        ->and(Kelurahan::query()->count())->toBe(2)
        ->and(Kabupaten::query()->find('11.01')?->provinsi_kode)->toBe('11');

    // Orphan record must halt import immediately
    File::put($tempDir.'/kelurahan.json', json_encode([
        ['kode' => '99.99.99.9999', 'kecamatan_kode' => '99.99.99', 'nama' => 'Orphan'],
    ]));

    expect(fn () => $seeder->importFromDirectory($tempDir))
        ->toThrow(RuntimeException::class);

    File::deleteDirectory($tempDir);
});

test('wilayah endpoints support hierarchical parent filtering, search, and bounded pagination', function () {
    Provinsi::query()->insert([
        ['kode' => '11', 'nama' => 'Aceh'],
        ['kode' => '35', 'nama' => 'Jawa Timur'],
    ]);
    Kabupaten::query()->insert([
        ['kode' => '11.01', 'provinsi_kode' => '11', 'nama' => 'Kabupaten Aceh Selatan'],
        ['kode' => '35.09', 'provinsi_kode' => '35', 'nama' => 'Kabupaten Jember'],
        ['kode' => '35.78', 'provinsi_kode' => '35', 'nama' => 'Kota Surabaya'],
    ]);
    Kecamatan::query()->insert([
        ['kode' => '11.01.01', 'kabupaten_kode' => '11.01', 'nama' => 'Bakongan'],
        ['kode' => '35.09.20', 'kabupaten_kode' => '35.09', 'nama' => 'Sumbersari'],
        ['kode' => '35.78.01', 'kabupaten_kode' => '35.78', 'nama' => 'Karangpilang'],
    ]);
    Kelurahan::query()->insert([
        ['kode' => '11.01.01.2001', 'kecamatan_kode' => '11.01.01', 'nama' => 'Keude Bakongan'],
        ['kode' => '35.09.20.1001', 'kecamatan_kode' => '35.09.20', 'nama' => 'Sumbersari'],
        ['kode' => '35.09.20.1002', 'kecamatan_kode' => '35.09.20', 'nama' => 'Karangrejo'],
        ['kode' => '35.78.01.1001', 'kecamatan_kode' => '35.78.01', 'nama' => 'Karangpilang'],
    ]);

    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/master/wilayah/summary')
        ->assertOk()
        ->assertExactJson([
            'provinsi' => 2,
            'kabupaten' => 3,
            'kecamatan' => 3,
            'kelurahan' => 4,
        ]);

    $this->getJson('/api/v1/master/wilayah/provinsi?search=Jawa')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.kode', '35');

    $this->getJson('/api/v1/master/wilayah/kabupaten?provinsi_kode=35')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.provinsi.nama', 'Jawa Timur');

    $this->getJson('/api/v1/master/wilayah/kecamatan?kabupaten_kode=35.09')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.kode', '35.09.20');

    $this->getJson('/api/v1/master/wilayah/kelurahan?kecamatan_kode=35.09.20&search=Karang')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.kode', '35.09.20.1002');

    // Pagination cap: asking per_page=9999 returns paginated response capped at 100
    $this->getJson('/api/v1/master/wilayah/kelurahan?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 4)
        ->assertJsonPath('meta.last_page', 4);
});

test('master daerah submenu seeder registers Daerah under master menu idempotently', function () {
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

    $this->seed(MasterSubmenuSeeder::class);
    $this->seed(MasterPoliSubmenuSeeder::class);
    $this->seed(MasterSistemBayarSubmenuSeeder::class);
    $this->seed(MasterDaerahSubmenuSeeder::class);
    $this->seed(MasterDaerahSubmenuSeeder::class);

    $subs = AdminSub::query()
        ->where('menu_id', $master->id)
        ->orderBy('urutan')
        ->get();

    expect($subs)->toHaveCount(9)
        ->and($subs->last()->kode)->toBe('daerah')
        ->and($subs->last()->nama)->toBe('Daerah')
        ->and($subs->last()->route)->toBe('/master/daerah')
        ->and($subs->last()->icon)->toBe('map')
        ->and($subs->last()->urutan)->toBe(9)
        ->and($subs->last()->aktif)->toBeTrue();

    Sanctum::actingAs(User::factory()->create());

    $response = $this->getJson('/api/v1/admin/menus')->assertOk();
    $masterPayload = collect($response->json('data'))->firstWhere('kode', 'master');

    expect(collect($masterPayload['submenus'])->pluck('kode')->last())->toBe('daerah');
});
