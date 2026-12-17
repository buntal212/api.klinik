<?php

use App\Models\Master\Obat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('obat table matches required schema without soft deletes', function () {
    expect(Schema::hasTable('obat'))->toBeTrue()
        ->and(Schema::hasColumns('obat', [
            'id',
            'kode_kfa',
            'nama_obat',
            'jenis',
            'bentuk_sediaan',
            'kekuatan',
            'satuan',
            'harga',
            'is_active',
            'created_at',
            'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumn('obat', 'deleted_at'))->toBeFalse();
});

test('obat endpoints require authentication and enforce policy authorization', function () {
    $this->getJson('/api/v1/master/obat')->assertUnauthorized();
    $this->getJson('/api/v1/master/obat/summary')->assertUnauthorized();
    $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA001',
        'nama_obat' => 'Paracetamol 500mg',
        'jenis' => 'Farmasi',
        'harga' => 1500.00,
    ])->assertUnauthorized();
    $this->getJson('/api/v1/master/obat/1')->assertUnauthorized();
    $this->putJson('/api/v1/master/obat/1', [
        'nama_obat' => 'Paracetamol 500mg Updated',
    ])->assertUnauthorized();
    $this->patchJson('/api/v1/master/obat/1/status', ['is_active' => false])->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());

    $created = $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA001',
        'nama_obat' => 'Paracetamol 500mg',
        'jenis' => 'Farmasi',
        'harga' => 1500.00,
    ])->assertCreated()->json('data');

    Gate::before(fn () => false);

    $this->getJson('/api/v1/master/obat')->assertForbidden();
    $this->getJson('/api/v1/master/obat/summary')->assertForbidden();
    $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA002',
        'nama_obat' => 'Amoxicillin 500mg',
        'jenis' => 'Farmasi',
        'harga' => 3500.00,
    ])->assertForbidden();
    $this->getJson("/api/v1/master/obat/{$created['id']}")->assertForbidden();
    $this->putJson("/api/v1/master/obat/{$created['id']}", [
        'nama_obat' => 'Paracetamol 500mg Updated',
    ])->assertForbidden();
    $this->patchJson("/api/v1/master/obat/{$created['id']}/status", ['is_active' => false])->assertForbidden();
});

test('creates obat with unique kode_kfa and validates required fields and jenis options', function () {
    Sanctum::actingAs(User::factory()->create());

    $first = $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA001',
        'nama_obat' => 'Paracetamol 500mg',
        'jenis' => 'Farmasi',
        'bentuk_sediaan' => 'Tablet',
        'kekuatan' => '500 mg',
        'satuan' => 'Tablet',
        'harga' => 1500.00,
    ])->assertCreated();

    $second = $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA002',
        'nama_obat' => 'Amoxicillin 500mg',
        'jenis' => 'Farmasi',
        'bentuk_sediaan' => 'Kapsul',
        'kekuatan' => '500 mg',
        'satuan' => 'Kapsul',
        'harga' => 3500.00,
    ])->assertCreated();

    $third = $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA003',
        'nama_obat' => 'Masker Medis 3 Lapis',
        'jenis' => 'Alkes',
        'bentuk_sediaan' => 'Unit',
        'satuan' => 'Unit',
        'harga' => 1000.00,
    ])->assertCreated();

    expect($first->json('data.kode_kfa'))->toBe('KFA001')
        ->and($first->json('data.jenis'))->toBe('Farmasi')
        ->and($first->json('data.harga'))->toBe(1500.0)
        ->and($second->json('data.kode_kfa'))->toBe('KFA002')
        ->and($third->json('data.jenis'))->toBe('Alkes')
        ->and($third->json('data.is_active'))->toBeTrue();

    $id = $first->json('data.id');

    $this->getJson("/api/v1/master/obat/{$id}")
        ->assertOk()
        ->assertJsonPath('data.kode_kfa', 'KFA001')
        ->assertJsonPath('data.nama_obat', 'Paracetamol 500mg')
        ->assertJsonPath('data.jenis', 'Farmasi')
        ->assertJsonPath('data.harga', 1500.0);

    $this->putJson("/api/v1/master/obat/{$id}", [
        'kode_kfa' => 'KFA999',
        'nama_obat' => 'Paracetamol 500mg Updated',
        'jenis' => 'Alkes',
        'harga' => 2000.00,
    ])->assertOk()
        ->assertJsonPath('data.kode_kfa', 'KFA001')
        ->assertJsonPath('data.nama_obat', 'Paracetamol 500mg Updated')
        ->assertJsonPath('data.jenis', 'Alkes')
        ->assertJsonPath('data.harga', 2000.0);
});

test('validates required fields, jenis options, max lengths, numeric harga, and disallows permanent delete', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => '',
        'nama_obat' => '',
        'jenis' => 'TidakValid',
        'harga' => 'abc',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode_kfa', 'nama_obat', 'jenis', 'harga']);

    $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => str_repeat('X', 31),
        'nama_obat' => str_repeat('X', 256),
        'jenis' => 'Farmasi',
        'bentuk_sediaan' => str_repeat('X', 101),
        'kekuatan' => str_repeat('X', 101),
        'satuan' => str_repeat('X', 51),
        'harga' => -100,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode_kfa', 'nama_obat', 'bentuk_sediaan', 'kekuatan', 'satuan', 'harga']);

    $created = $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA999',
        'nama_obat' => 'Obat Test',
        'jenis' => 'Farmasi',
        'harga' => 5000.00,
    ])->assertCreated();

    $id = $created->json('data.id');

    $this->putJson("/api/v1/master/obat/{$id}", [
        'kode_kfa' => '',
        'nama_obat' => '',
        'jenis' => 'TidakValid',
        'harga' => 'abc',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode_kfa', 'nama_obat', 'jenis', 'harga']);

    $this->deleteJson("/api/v1/master/obat/{$id}")
        ->assertMethodNotAllowed();
});

test('supports search, jenis filter, status filter, pagination, status toggle, and accurate summary counts', function () {
    Sanctum::actingAs(User::factory()->create());

    $o1 = $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA001',
        'nama_obat' => 'Paracetamol 500mg',
        'jenis' => 'Farmasi',
        'harga' => 1500.00,
        'is_active' => true,
    ])->assertCreated()->json('data');

    $o2 = $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA002',
        'nama_obat' => 'Amoxicillin 500mg',
        'jenis' => 'Farmasi',
        'harga' => 3500.00,
        'is_active' => true,
    ])->assertCreated()->json('data');

    $o3 = $this->postJson('/api/v1/master/obat', [
        'kode_kfa' => 'KFA003',
        'nama_obat' => 'Masker Medis 3 Lapis',
        'jenis' => 'Alkes',
        'harga' => 1000.00,
        'is_active' => false,
    ])->assertCreated()->json('data');

    $this->getJson('/api/v1/master/obat/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    $this->getJson('/api/v1/master/obat?search=KFA001')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $o1['id']);

    $this->getJson('/api/v1/master/obat?search=Paracetamol')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $o1['id']);

    $this->getJson('/api/v1/master/obat?jenis=Alkes')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $o3['id']);

    $this->getJson('/api/v1/master/obat?is_active=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $o3['id']);

    $page1 = $this->getJson('/api/v1/master/obat?per_page=2&page=1')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('summary.total', 3)
        ->assertJsonPath('summary.aktif', 2)
        ->assertJsonPath('summary.nonaktif', 1);

    expect($page1->json('links.next'))->not->toBeNull();

    $this->getJson('/api/v1/master/obat?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->patchJson("/api/v1/master/obat/{$o1['id']}/status", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson("/api/v1/master/obat/{$o3['id']}/status")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    $this->getJson('/api/v1/master/obat/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    expect(Obat::query()->count())->toBe(3);
});
