<?php

use App\Models\Master\Tarif;
use App\Models\Master\Tindakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('tarif table matches required schema without soft deletes', function () {
    expect(Schema::hasTable('tarif'))->toBeTrue()
        ->and(Schema::hasColumns('tarif', [
            'id',
            'kode_tarif',
            'nama_tarif',
            'jenis',
            'tindakan_id',
            'harga',
            'keterangan',
            'is_active',
            'created_at',
            'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumn('tarif', 'deleted_at'))->toBeFalse();

    expect(Schema::hasTable('tarif_code_sequences'))->toBeTrue()
        ->and(Schema::hasColumns('tarif_code_sequences', [
            'id',
            'kode_key',
            'nomor_terakhir',
            'created_at',
            'updated_at',
        ]))->toBeTrue();
});

test('tarif endpoints require authentication and enforce policy authorization', function () {
    $this->getJson('/api/v1/master/tarif')->assertUnauthorized();
    $this->getJson('/api/v1/master/tarif/summary')->assertUnauthorized();
    $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'TAR001',
        'nama_tarif' => 'Konsultasi Umum',
        'jenis' => 'Tindakan',
        'harga' => 75000.00,
    ])->assertUnauthorized();
    $this->getJson('/api/v1/master/tarif/1')->assertUnauthorized();
    $this->putJson('/api/v1/master/tarif/1', [
        'nama_tarif' => 'Konsultasi Umum Updated',
    ])->assertUnauthorized();
    $this->patchJson('/api/v1/master/tarif/1/status', ['is_active' => false])->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());

    $created = $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'TAR001',
        'nama_tarif' => 'Konsultasi Umum',
        'jenis' => 'Tindakan',
        'harga' => 75000.00,
    ])->assertCreated()->json('data');

    Gate::before(fn () => false);

    $this->getJson('/api/v1/master/tarif')->assertForbidden();
    $this->getJson('/api/v1/master/tarif/summary')->assertForbidden();
    $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'TAR002',
        'nama_tarif' => 'Konsultasi Spesialis',
        'jenis' => 'Tindakan',
        'harga' => 150000.00,
    ])->assertForbidden();
    $this->getJson("/api/v1/master/tarif/{$created['id']}")->assertForbidden();
    $this->putJson("/api/v1/master/tarif/{$created['id']}", [
        'nama_tarif' => 'Konsultasi Umum Updated',
    ])->assertForbidden();
    $this->patchJson("/api/v1/master/tarif/{$created['id']}/status", ['is_active' => false])->assertForbidden();
});

test('creates tarif with auto-generated kode_tarif sequence and validates required fields', function () {
    Sanctum::actingAs(User::factory()->create());

    $first = $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'CUSTOM-IGNORED',
        'nama_tarif' => 'Konsultasi Umum',
        'jenis' => 'Tindakan',
        'harga' => 75000.00,
    ])->assertCreated();

    $second = $this->postJson('/api/v1/master/tarif', [
        'nama_tarif' => 'Konsultasi Spesialis',
        'jenis' => 'Tindakan',
        'harga' => 150000.00,
    ])->assertCreated();

    $third = $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'CUSTOM-003',
        'nama_tarif' => 'Pemeriksaan Fisik Lengkap',
        'jenis' => 'Tindakan',
        'harga' => 100000.00,
        'is_active' => false,
    ])->assertCreated();

    expect($first->json('data.kode_tarif'))->toBe('TAR001')
        ->and($first->json('data.is_active'))->toBeTrue()
        ->and($second->json('data.kode_tarif'))->toBe('TAR002')
        ->and($third->json('data.kode_tarif'))->toBe('CUSTOM-003')
        ->and($third->json('data.is_active'))->toBeFalse();

    $id = $first->json('data.id');

    $this->getJson("/api/v1/master/tarif/{$id}")
        ->assertOk()
        ->assertJsonPath('data.kode_tarif', 'TAR001')
        ->assertJsonPath('data.nama_tarif', 'Konsultasi Umum')
        ->assertJsonPath('data.jenis', 'Tindakan')
        ->assertJsonPath('data.harga', 75000.0);

    $this->putJson("/api/v1/master/tarif/{$id}", [
        'kode_tarif' => 'TAR999',
        'nama_tarif' => 'Konsultasi Umum Updated',
        'jenis' => 'Administrasi',
        'harga' => 80000.00,
    ])->assertOk()
        ->assertJsonPath('data.kode_tarif', 'TAR001')
        ->assertJsonPath('data.nama_tarif', 'Konsultasi Umum Updated')
        ->assertJsonPath('data.jenis', 'Administrasi')
        ->assertJsonPath('data.harga', 80000.0);
});

test('validates required fields, jenis options, numeric harga, and disallows permanent delete', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => '',
        'nama_tarif' => '',
        'jenis' => 'TidakValid',
        'harga' => 'abc',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode_tarif', 'nama_tarif', 'jenis', 'harga']);

    $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => str_repeat('X', 21),
        'nama_tarif' => str_repeat('X', 151),
        'jenis' => 'Tindakan',
        'harga' => -100,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode_tarif', 'nama_tarif', 'harga']);

    $created = $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'TAR999',
        'nama_tarif' => 'Tarif Test',
        'jenis' => 'Tindakan',
        'harga' => 50000.00,
    ])->assertCreated();

    $id = $created->json('data.id');

    $this->putJson("/api/v1/master/tarif/{$id}", [
        'kode_tarif' => '',
        'nama_tarif' => '',
        'jenis' => 'TidakValid',
        'harga' => 'abc',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode_tarif', 'nama_tarif', 'jenis', 'harga']);

    $this->deleteJson("/api/v1/master/tarif/{$id}")
        ->assertMethodNotAllowed();
});

test('supports search, jenis filter, status filter, pagination, status toggle, and accurate summary counts', function () {
    Sanctum::actingAs(User::factory()->create());

    $t1 = $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'TAR001',
        'nama_tarif' => 'Konsultasi Umum',
        'jenis' => 'Tindakan',
        'harga' => 75000.00,
        'is_active' => true,
    ])->assertCreated()->json('data');

    $t2 = $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'TAR002',
        'nama_tarif' => 'Konsultasi Spesialis',
        'jenis' => 'Tindakan',
        'harga' => 150000.00,
        'is_active' => true,
    ])->assertCreated()->json('data');

    $t3 = $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'TAR003',
        'nama_tarif' => 'Administrasi Pendaftaran',
        'jenis' => 'Administrasi',
        'harga' => 25000.00,
        'is_active' => false,
    ])->assertCreated()->json('data');

    $this->getJson('/api/v1/master/tarif/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    $this->getJson('/api/v1/master/tarif?search=TAR001')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $t1['id']);

    $this->getJson('/api/v1/master/tarif?search=Konsultasi')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/v1/master/tarif?jenis=Administrasi')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $t3['id']);

    $this->getJson('/api/v1/master/tarif?is_active=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $t3['id']);

    $page1 = $this->getJson('/api/v1/master/tarif?per_page=2&page=1')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('summary.total', 3)
        ->assertJsonPath('summary.aktif', 2)
        ->assertJsonPath('summary.nonaktif', 1);

    expect($page1->json('links.next'))->not->toBeNull();

    $this->getJson('/api/v1/master/tarif?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->patchJson("/api/v1/master/tarif/{$t1['id']}/status", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson("/api/v1/master/tarif/{$t3['id']}/status")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    $this->getJson('/api/v1/master/tarif/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    expect(Tarif::query()->count())->toBe(3);
});

test('tarif with tindakan_id relation loads correctly in resource', function () {
    Sanctum::actingAs(User::factory()->create());

    $tindakan = Tindakan::query()->create([
        'kode' => '01.6',
        'nama_en' => 'Diagnostic ultrasound of heart',
        'nama_id' => 'Ultrasonografi diagnostik jantung',
        'kategori' => 'Pemeriksaan diagnostik',
        'is_active' => true,
    ]);

    $tarif = $this->postJson('/api/v1/master/tarif', [
        'kode_tarif' => 'TAR010',
        'nama_tarif' => 'USG Jantung',
        'jenis' => 'Radiologi',
        'tindakan_id' => $tindakan->id,
        'harga' => 250000.00,
    ])->assertCreated()->json('data');

    $this->getJson("/api/v1/master/tarif/{$tarif['id']}")
        ->assertOk()
        ->assertJsonPath('data.tindakan_id', $tindakan->id)
        ->assertJsonPath('data.tindakan.id', $tindakan->id)
        ->assertJsonPath('data.tindakan.kode', '01.6')
        ->assertJsonPath('data.tindakan.nama_id', 'Ultrasonografi diagnostik jantung');
});
