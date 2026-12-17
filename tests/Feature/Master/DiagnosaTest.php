<?php

use App\Models\Master\Diagnosa;
use App\Models\Pengaturan\AdminMenu;
use App\Models\Pengaturan\AdminSub;
use App\Models\User;
use Database\Seeders\Master\MasterMedisSubmenuSeeder;
use Database\Seeders\Master\MasterSubmenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('diagnosa table matches required schema without soft deletes', function () {
    expect(Schema::hasTable('diagnosa'))->toBeTrue()
        ->and(Schema::hasColumns('diagnosa', [
            'id',
            'kode',
            'nama_en',
            'nama_id',
            'kategori',
            'is_active',
            'created_at',
            'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumn('diagnosa', 'deleted_at'))->toBeFalse();
});

test('diagnosa endpoints require authentication and enforce policy authorization', function () {
    $this->getJson('/api/v1/master/diagnosa')->assertUnauthorized();
    $this->getJson('/api/v1/master/diagnosa/summary')->assertUnauthorized();
    $this->postJson('/api/v1/master/diagnosa', [
        'kode' => 'A00.0',
        'nama_en' => 'Cholera',
        'nama_id' => 'Kolera',
        'kategori' => 'Penyakit infeksi',
    ])->assertUnauthorized();
    $this->getJson('/api/v1/master/diagnosa/1')->assertUnauthorized();
    $this->putJson('/api/v1/master/diagnosa/1', [
        'nama_id' => 'Kolera Updated',
    ])->assertUnauthorized();
    $this->patchJson('/api/v1/master/diagnosa/1/status', ['is_active' => false])->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());

    $created = $this->postJson('/api/v1/master/diagnosa', [
        'kode' => 'A00.0',
        'nama_en' => 'Cholera',
        'nama_id' => 'Kolera',
        'kategori' => 'Penyakit infeksi',
    ])->assertCreated()->json('data');

    Gate::before(fn () => false);

    $this->getJson('/api/v1/master/diagnosa')->assertForbidden();
    $this->getJson('/api/v1/master/diagnosa/summary')->assertForbidden();
    $this->postJson('/api/v1/master/diagnosa', [
        'kode' => 'A00.1',
        'nama_en' => 'Cholera due to Vibrio cholerae 01, biovar eltor',
        'nama_id' => 'Kolera akibat Vibrio cholerae 01, biovar eltor',
        'kategori' => 'Penyakit infeksi',
    ])->assertForbidden();
    $this->getJson("/api/v1/master/diagnosa/{$created['id']}")->assertForbidden();
    $this->putJson("/api/v1/master/diagnosa/{$created['id']}", [
        'nama_id' => 'Kolera Updated',
    ])->assertForbidden();
    $this->patchJson("/api/v1/master/diagnosa/{$created['id']}/status", ['is_active' => false])->assertForbidden();
});

test('creates diagnosa with unique kode and validates required fields', function () {
    Sanctum::actingAs(User::factory()->create());

    $first = $this->postJson('/api/v1/master/diagnosa', [
        'kode' => 'A00.0',
        'nama_en' => 'Cholera due to Vibrio cholerae 01, biovar cholerae',
        'nama_id' => 'Kolera disebabkan Vibrio cholerae 01, biovar cholerae',
        'kategori' => 'Penyakit infeksi dan parasit tertentu',
    ])->assertCreated();

    $second = $this->postJson('/api/v1/master/diagnosa', [
        'kode' => 'A00.1',
        'nama_en' => 'Cholera due to Vibrio cholerae 01, biovar eltor',
        'nama_id' => 'Kolera akibat Vibrio cholerae 01, biovar eltor',
        'kategori' => 'Penyakit infeksi dan parasit tertentu',
    ])->assertCreated();

    expect($first->json('data.kode'))->toBe('A00.0')
        ->and($first->json('data.is_active'))->toBeTrue()
        ->and($second->json('data.kode'))->toBe('A00.1');

    $id = $first->json('data.id');

    $this->getJson("/api/v1/master/diagnosa/{$id}")
        ->assertOk()
        ->assertJsonPath('data.kode', 'A00.0')
        ->assertJsonPath('data.nama_id', 'Kolera disebabkan Vibrio cholerae 01, biovar cholerae')
        ->assertJsonPath('data.kategori', 'Penyakit infeksi dan parasit tertentu');

    $this->putJson("/api/v1/master/diagnosa/{$id}", [
        'kode' => 'A99.9',
        'nama_id' => 'Kolera Updated',
        'kategori' => 'Penyakit infeksi',
    ])->assertOk()
        ->assertJsonPath('data.kode', 'A00.0')
        ->assertJsonPath('data.nama_id', 'Kolera Updated')
        ->assertJsonPath('data.kategori', 'Penyakit infeksi');
});

test('validates required fields, max lengths, and disallows permanent delete', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/master/diagnosa', [
        'kode' => '',
        'nama_en' => '',
        'nama_id' => '',
        'kategori' => '',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode', 'nama_en', 'nama_id', 'kategori']);

    $this->postJson('/api/v1/master/diagnosa', [
        'kode' => str_repeat('X', 11),
        'nama_en' => str_repeat('X', 256),
        'nama_id' => str_repeat('X', 256),
        'kategori' => str_repeat('X', 151),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode', 'nama_en', 'nama_id', 'kategori']);

    $created = $this->postJson('/api/v1/master/diagnosa', [
        'kode' => 'Z00.0',
        'nama_en' => 'General examination',
        'nama_id' => 'Pemeriksaan umum',
        'kategori' => 'Faktor mempengaruhi status kesehatan',
    ])->assertCreated();

    $id = $created->json('data.id');

    $this->putJson("/api/v1/master/diagnosa/{$id}", [
        'kode' => '',
        'nama_en' => '',
        'nama_id' => '',
        'kategori' => '',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode', 'nama_en', 'nama_id', 'kategori']);

    $this->deleteJson("/api/v1/master/diagnosa/{$id}")
        ->assertMethodNotAllowed();
});

test('supports search, kategori filter, status filter, pagination, status toggle, and accurate summary counts', function () {
    Sanctum::actingAs(User::factory()->create());

    $d1 = $this->postJson('/api/v1/master/diagnosa', [
        'kode' => 'A00.0',
        'nama_en' => 'Cholera',
        'nama_id' => 'Kolera',
        'kategori' => 'Penyakit infeksi dan parasit tertentu',
        'is_active' => true,
    ])->assertCreated()->json('data');

    $d2 = $this->postJson('/api/v1/master/diagnosa', [
        'kode' => 'I10',
        'nama_en' => 'Essential hypertension',
        'nama_id' => 'Hipertensi esensial',
        'kategori' => 'Penyakit sistem sirkulasi',
        'is_active' => true,
    ])->assertCreated()->json('data');

    $d3 = $this->postJson('/api/v1/master/diagnosa', [
        'kode' => 'E11.9',
        'nama_en' => 'Type 2 diabetes mellitus without complications',
        'nama_id' => 'Diabetes mellitus tipe 2 tanpa komplikasi',
        'kategori' => 'Penyakit endokrin, nutrisi, dan metabolik',
        'is_active' => false,
    ])->assertCreated()->json('data');

    $this->getJson('/api/v1/master/diagnosa/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    $this->getJson('/api/v1/master/diagnosa?search=A00')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $d1['id']);

    $this->getJson('/api/v1/master/diagnosa?search=Hipertensi')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $d2['id']);

    $this->getJson('/api/v1/master/diagnosa?kategori=Penyakit sistem sirkulasi')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $d2['id']);

    $this->getJson('/api/v1/master/diagnosa?is_active=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $d3['id']);

    $page1 = $this->getJson('/api/v1/master/diagnosa?per_page=2&page=1')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('summary.total', 3)
        ->assertJsonPath('summary.aktif', 2)
        ->assertJsonPath('summary.nonaktif', 1);

    expect($page1->json('links.next'))->not->toBeNull();

    $this->getJson('/api/v1/master/diagnosa?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->patchJson("/api/v1/master/diagnosa/{$d1['id']}/status", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson("/api/v1/master/diagnosa/{$d3['id']}/status")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    $this->getJson('/api/v1/master/diagnosa/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    expect(Diagnosa::query()->count())->toBe(3);
});

test('master medis submenu seeder places diagnosa, tindakan, obat, tarif idempotently', function () {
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
    $this->seed(MasterMedisSubmenuSeeder::class);
    $this->seed(MasterMedisSubmenuSeeder::class);

    $subs = AdminSub::query()
        ->where('menu_id', $master->id)
        ->whereIn('kode', ['diagnosa', 'tindakan', 'obat', 'tarif'])
        ->orderBy('urutan')
        ->get();

    expect($subs)->toHaveCount(4)
        ->and($subs[0]->kode)->toBe('diagnosa')
        ->and($subs[0]->nama)->toBe('Diagnosa (ICD-10)')
        ->and($subs[0]->route)->toBe('/master/diagnosa')
        ->and($subs[0]->icon)->toBe('local_hospital')
        ->and($subs[1]->kode)->toBe('tindakan')
        ->and($subs[1]->nama)->toBe('Tindakan (ICD-9-CM)')
        ->and($subs[1]->route)->toBe('/master/tindakan')
        ->and($subs[1]->icon)->toBe('healing')
        ->and($subs[2]->kode)->toBe('obat')
        ->and($subs[2]->nama)->toBe('Obat (KFA)')
        ->and($subs[2]->route)->toBe('/master/obat')
        ->and($subs[2]->icon)->toBe('medication')
        ->and($subs[3]->kode)->toBe('tarif')
        ->and($subs[3]->nama)->toBe('Tarif')
        ->and($subs[3]->route)->toBe('/master/tarif')
        ->and($subs[3]->icon)->toBe('attach_money');
});
