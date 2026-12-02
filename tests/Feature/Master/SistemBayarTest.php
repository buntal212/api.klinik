<?php

use App\Models\Master\SistemBayar;
use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use App\Models\User;
use Database\Seeders\Master\MasterPoliSubmenuSeeder;
use Database\Seeders\Master\MasterSistemBayarSubmenuSeeder;
use Database\Seeders\Master\MasterSubmenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('sistem_bayar table matches required schema without soft deletes', function () {
    expect(Schema::hasTable('sistem_bayar'))->toBeTrue()
        ->and(Schema::hasColumns('sistem_bayar', [
            'id',
            'kode_sistem_bayar',
            'nama_sistem_bayar',
            'jenis',
            'kode_bpjs',
            'deskripsi',
            'is_active',
            'created_at',
            'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumn('sistem_bayar', 'deleted_at'))->toBeFalse();
});

test('sistem bayar endpoints require authentication and enforce policy authorization', function () {
    $this->getJson('/api/v1/master/sistembayar')->assertUnauthorized();
    $this->getJson('/api/v1/master/sistembayar/summary')->assertUnauthorized();
    $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => 'Tunai Mandiri',
        'jenis' => 'Mandiri',
    ])->assertUnauthorized();
    $this->getJson('/api/v1/master/sistembayar/1')->assertUnauthorized();
    $this->putJson('/api/v1/master/sistembayar/1', [
        'nama_sistem_bayar' => 'Tunai Mandiri',
        'jenis' => 'Mandiri',
    ])->assertUnauthorized();
    $this->patchJson('/api/v1/master/sistembayar/1/status', ['is_active' => false])->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());

    $created = $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => 'Tunai Mandiri',
        'jenis' => 'Mandiri',
    ])->assertCreated()->json('data');

    Gate::before(fn () => false);

    $this->getJson('/api/v1/master/sistembayar')->assertForbidden();
    $this->getJson('/api/v1/master/sistembayar/summary')->assertForbidden();
    $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => 'BPJS Kesehatan',
        'jenis' => 'Jaminan',
    ])->assertForbidden();
    $this->getJson("/api/v1/master/sistembayar/{$created['id']}")->assertForbidden();
    $this->putJson("/api/v1/master/sistembayar/{$created['id']}", [
        'nama_sistem_bayar' => 'Tunai',
        'jenis' => 'Mandiri',
    ])->assertForbidden();
    $this->patchJson("/api/v1/master/sistembayar/{$created['id']}/status", ['is_active' => false])->assertForbidden();
});

test('creates sistem bayar with sequential unique kode_sistem_bayar and keeps code immutable on update', function () {
    Sanctum::actingAs(User::factory()->create());

    $first = $this->postJson('/api/v1/master/sistembayar', [
        'kode_sistem_bayar' => 'CUSTOM-IGNORED',
        'nama_sistem_bayar' => 'Pasien Umum / Mandiri',
        'jenis' => 'Mandiri',
        'deskripsi' => 'Pembayaran langsung oleh pasien.',
    ])->assertCreated();

    $second = $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => 'BPJS Kesehatan',
        'jenis' => 'Jaminan',
        'kode_bpjs' => 'BPJS-PBI',
    ])->assertCreated();

    $third = $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => 'Asuransi Kesehatan Swasta',
        'jenis' => 'Asuransi',
        'is_active' => false,
    ])->assertCreated();

    expect($first->json('data.kode_sistem_bayar'))->toBe('SB001')
        ->and($first->json('data.is_active'))->toBeTrue()
        ->and($second->json('data.kode_sistem_bayar'))->toBe('SB002')
        ->and($third->json('data.kode_sistem_bayar'))->toBe('SB003')
        ->and($third->json('data.is_active'))->toBeFalse();

    $id = $first->json('data.id');

    $this->getJson("/api/v1/master/sistembayar/{$id}")
        ->assertOk()
        ->assertJsonPath('data.kode_sistem_bayar', 'SB001')
        ->assertJsonPath('data.jenis', 'Mandiri');

    $this->putJson("/api/v1/master/sistembayar/{$id}", [
        'kode_sistem_bayar' => 'SB999',
        'nama_sistem_bayar' => 'Pasien Mandiri Tunai',
        'jenis' => 'Gratis',
        'kode_bpjs' => 'FREE-01',
        'deskripsi' => 'Deskripsi diperbarui.',
        'is_active' => true,
    ])->assertOk()
        ->assertJsonPath('data.kode_sistem_bayar', 'SB001')
        ->assertJsonPath('data.nama_sistem_bayar', 'Pasien Mandiri Tunai')
        ->assertJsonPath('data.jenis', 'Gratis')
        ->assertJsonPath('data.kode_bpjs', 'FREE-01')
        ->assertJsonPath('data.deskripsi', 'Deskripsi diperbarui.');
});

test('validates required fields, jenis options, max lengths, and disallows permanent delete', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => '',
        'jenis' => 'KreditPribadi',
        'kode_bpjs' => str_repeat('X', 21),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['nama_sistem_bayar', 'jenis', 'kode_bpjs']);

    $created = $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => 'Perusahaan Mitra',
        'jenis' => 'Perusahaan',
    ])->assertCreated();

    $id = $created->json('data.id');

    $this->putJson("/api/v1/master/sistembayar/{$id}", [
        'nama_sistem_bayar' => '',
        'jenis' => 'TidakValid',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['nama_sistem_bayar', 'jenis']);

    $this->deleteJson("/api/v1/master/sistembayar/{$id}")
        ->assertMethodNotAllowed();
});

test('supports search, jenis filter, status filter, pagination, status toggle, and accurate summary counts', function () {
    Sanctum::actingAs(User::factory()->create());

    $sb1 = $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => 'Mandiri Tunai',
        'jenis' => 'Mandiri',
        'is_active' => true,
    ])->assertCreated()->json('data');

    $sb2 = $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => 'BPJS Kesehatan',
        'jenis' => 'Jaminan',
        'kode_bpjs' => 'JKN',
        'is_active' => true,
    ])->assertCreated()->json('data');

    $sb3 = $this->postJson('/api/v1/master/sistembayar', [
        'nama_sistem_bayar' => 'PT Mitra Sejahtera',
        'jenis' => 'Perusahaan',
        'is_active' => false,
    ])->assertCreated()->json('data');

    $this->getJson('/api/v1/master/sistembayar/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    $this->getJson('/api/v1/master/sistembayar?search=SB002')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $sb2['id']);

    $this->getJson('/api/v1/master/sistembayar?search=Mitra')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $sb3['id']);

    $this->getJson('/api/v1/master/sistembayar?jenis=Jaminan')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $sb2['id']);

    $this->getJson('/api/v1/master/sistembayar?is_active=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $sb3['id']);

    $page1 = $this->getJson('/api/v1/master/sistembayar?per_page=2&page=1')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('summary.total', 3)
        ->assertJsonPath('summary.aktif', 2)
        ->assertJsonPath('summary.nonaktif', 1);

    expect($page1->json('links.next'))->not->toBeNull();

    $this->getJson('/api/v1/master/sistembayar?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->patchJson("/api/v1/master/sistembayar/{$sb1['id']}/status", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson("/api/v1/master/sistembayar/{$sb3['id']}/status")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    $this->getJson('/api/v1/master/sistembayar/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    expect(SistemBayar::query()->count())->toBe(3);
});

test('master sistem bayar submenu seeder places sistem-bayar after poli idempotently and exposes it in admin menus api', function () {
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
    $this->seed(MasterSistemBayarSubmenuSeeder::class);

    $subs = AdminSub::query()
        ->where('menu_id', $master->id)
        ->orderBy('urutan')
        ->get();

    expect($subs)->toHaveCount(8)
        ->and($subs->last()->kode)->toBe('sistem-bayar')
        ->and($subs->last()->nama)->toBe('Sistem Bayar')
        ->and($subs->last()->route)->toBe('/master/sistem-bayar')
        ->and($subs->last()->icon)->toBe('payments')
        ->and($subs->last()->urutan)->toBe(8)
        ->and($subs->last()->aktif)->toBeTrue();

    Sanctum::actingAs(User::factory()->create());

    $response = $this->getJson('/api/v1/admin/menus')->assertOk();
    $masterPayload = collect($response->json('data'))->firstWhere('kode', 'master');

    expect($masterPayload)->not->toBeNull()
        ->and(collect($masterPayload['submenus'])->pluck('kode')->last())->toBe('sistem-bayar');
});
