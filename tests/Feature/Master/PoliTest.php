<?php

use App\Models\Master\Poli;
use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use App\Models\User;
use Database\Seeders\Master\MasterPoliSubmenuSeeder;
use Database\Seeders\Master\MasterSubmenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('poli table matches required schema without soft deletes or disallowed columns', function () {
    expect(Schema::hasTable('poli'))->toBeTrue()
        ->and(Schema::hasColumns('poli', [
            'id',
            'kode_poli',
            'nama_poli',
            'kode_bpjs',
            'kode_satu_sehat',
            'deskripsi',
            'is_active',
            'created_at',
            'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumn('poli', 'deleted_at'))->toBeFalse()
        ->and(Schema::hasColumn('poli', 'unit_kerja_id'))->toBeFalse()
        ->and(Schema::hasColumn('poli', 'lokasi'))->toBeFalse();
});

test('poli endpoints require authentication and enforce policy authorization', function () {
    $this->getJson('/api/v1/master/poli')->assertUnauthorized();
    $this->getJson('/api/v1/master/poli/summary')->assertUnauthorized();
    $this->postJson('/api/v1/master/poli', ['nama_poli' => 'Poli Umum'])->assertUnauthorized();
    $this->getJson('/api/v1/master/poli/1')->assertUnauthorized();
    $this->putJson('/api/v1/master/poli/1', ['nama_poli' => 'Poli Umum'])->assertUnauthorized();
    $this->patchJson('/api/v1/master/poli/1/status', ['is_active' => false])->assertUnauthorized();

    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $poli = $this->postJson('/api/v1/master/poli', ['nama_poli' => 'Poli Umum'])
        ->assertCreated()
        ->json('data');

    Gate::before(fn () => false);

    $this->getJson('/api/v1/master/poli')->assertForbidden();
    $this->getJson('/api/v1/master/poli/summary')->assertForbidden();
    $this->postJson('/api/v1/master/poli', ['nama_poli' => 'Poli Anak'])->assertForbidden();
    $this->getJson("/api/v1/master/poli/{$poli['id']}")->assertForbidden();
    $this->putJson("/api/v1/master/poli/{$poli['id']}", ['nama_poli' => 'Poli Ubah'])->assertForbidden();
    $this->patchJson("/api/v1/master/poli/{$poli['id']}/status", ['is_active' => false])->assertForbidden();
});

test('creates poli with sequential unique kode_poli and prevents changing kode_poli on update', function () {
    Sanctum::actingAs(User::factory()->create());

    $first = $this->postJson('/api/v1/master/poli', [
        'kode_poli' => 'TIDAK-BOLEH-CUSTOM',
        'nama_poli' => 'Poli Umum',
        'kode_bpjs' => '001',
        'kode_satu_sehat' => 'loc-umum-001',
        'deskripsi' => 'Pelayanan dokter umum.',
    ])->assertCreated();

    $second = $this->postJson('/api/v1/master/poli', [
        'nama_poli' => 'Poli Gigi',
    ])->assertCreated();

    $third = $this->postJson('/api/v1/master/poli', [
        'nama_poli' => 'Poli Anak',
        'is_active' => false,
    ])->assertCreated();

    expect($first->json('data.kode_poli'))->toBe('POL001')
        ->and($first->json('data.is_active'))->toBeTrue()
        ->and($second->json('data.kode_poli'))->toBe('POL002')
        ->and($third->json('data.kode_poli'))->toBe('POL003')
        ->and($third->json('data.is_active'))->toBeFalse();

    $poliId = $first->json('data.id');

    $this->getJson("/api/v1/master/poli/{$poliId}")
        ->assertOk()
        ->assertJsonPath('data.kode_poli', 'POL001')
        ->assertJsonPath('data.nama_poli', 'Poli Umum')
        ->assertJsonPath('data.kode_bpjs', '001')
        ->assertJsonPath('data.kode_satu_sehat', 'loc-umum-001');

    $this->putJson("/api/v1/master/poli/{$poliId}", [
        'kode_poli' => 'POL999',
        'nama_poli' => 'Poli Umum Utama',
        'kode_bpjs' => '001A',
        'kode_satu_sehat' => 'loc-umum-002',
        'deskripsi' => 'Deskripsi terbaru.',
        'is_active' => true,
    ])->assertOk()
        ->assertJsonPath('data.kode_poli', 'POL001')
        ->assertJsonPath('data.nama_poli', 'Poli Umum Utama')
        ->assertJsonPath('data.kode_bpjs', '001A')
        ->assertJsonPath('data.kode_satu_sehat', 'loc-umum-002')
        ->assertJsonPath('data.deskripsi', 'Deskripsi terbaru.');
});

test('validates required and max length fields and does not expose permanent delete', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/master/poli', [
        'nama_poli' => '',
        'kode_bpjs' => str_repeat('1', 21),
        'kode_satu_sehat' => str_repeat('a', 101),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['nama_poli', 'kode_bpjs', 'kode_satu_sehat']);

    $created = $this->postJson('/api/v1/master/poli', [
        'nama_poli' => 'Poli Jantung',
    ])->assertCreated();

    $poliId = $created->json('data.id');

    $this->putJson("/api/v1/master/poli/{$poliId}", [
        'nama_poli' => '',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['nama_poli']);

    $this->deleteJson("/api/v1/master/poli/{$poliId}")
        ->assertMethodNotAllowed();
});

test('supports search, status filter, pagination, status toggle, and accurate summary counts', function () {
    Sanctum::actingAs(User::factory()->create());

    $p1 = $this->postJson('/api/v1/master/poli', [
        'nama_poli' => 'Poli Penyakit Dalam',
        'kode_bpjs' => 'INT',
        'kode_satu_sehat' => 'ss-int',
        'is_active' => true,
    ])->assertCreated()->json('data');

    $p2 = $this->postJson('/api/v1/master/poli', [
        'nama_poli' => 'Poli Mata',
        'kode_bpjs' => 'MAT',
        'is_active' => true,
    ])->assertCreated()->json('data');

    $p3 = $this->postJson('/api/v1/master/poli', [
        'nama_poli' => 'Poli THT',
        'kode_bpjs' => 'THT',
        'is_active' => false,
    ])->assertCreated()->json('data');

    $this->getJson('/api/v1/master/poli/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    $this->getJson('/api/v1/master/poli?search=INT')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $p1['id']);

    $this->getJson('/api/v1/master/poli?search=POL002')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $p2['id']);

    $this->getJson('/api/v1/master/poli?search=THT')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $p3['id']);

    $this->getJson('/api/v1/master/poli?is_active=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $p3['id']);

    $page1 = $this->getJson('/api/v1/master/poli?per_page=2&page=1')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('summary.total', 3)
        ->assertJsonPath('summary.aktif', 2)
        ->assertJsonPath('summary.nonaktif', 1);

    expect($page1->json('links.next'))->not->toBeNull();

    $this->getJson('/api/v1/master/poli?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->patchJson("/api/v1/master/poli/{$p1['id']}/status", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson("/api/v1/master/poli/{$p3['id']}/status")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    $this->getJson('/api/v1/master/poli/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    expect(Poli::query()->count())->toBe(3);
});

test('master poli submenu seeder adds poli under master menu idempotently and exposes it in admin menus api', function () {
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
    $this->seed(MasterPoliSubmenuSeeder::class);

    $subs = AdminSub::query()
        ->where('menu_id', $master->id)
        ->orderBy('urutan')
        ->get();

    expect($subs)->toHaveCount(7)
        ->and($subs->last()->kode)->toBe('poli')
        ->and($subs->last()->nama)->toBe('Poli')
        ->and($subs->last()->route)->toBe('/master/poli')
        ->and($subs->last()->icon)->toBe('local_hospital')
        ->and($subs->last()->urutan)->toBe(7)
        ->and($subs->last()->aktif)->toBeTrue();

    Sanctum::actingAs(User::factory()->create());

    $response = $this->getJson('/api/v1/admin/menus')->assertOk();
    $masterPayload = collect($response->json('data'))->firstWhere('kode', 'master');

    expect($masterPayload)->not->toBeNull()
        ->and(collect($masterPayload['submenus'])->pluck('kode')->last())->toBe('poli');
});
