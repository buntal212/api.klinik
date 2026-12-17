<?php

use App\Models\Master\Tindakan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('tindakan table matches required schema without soft deletes', function () {
    expect(Schema::hasTable('tindakan'))->toBeTrue()
        ->and(Schema::hasColumns('tindakan', [
            'id',
            'kode',
            'nama_en',
            'nama_id',
            'kategori',
            'is_active',
            'created_at',
            'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumn('tindakan', 'deleted_at'))->toBeFalse();
});

test('tindakan endpoints require authentication and enforce policy authorization', function () {
    $this->getJson('/api/v1/master/tindakan')->assertUnauthorized();
    $this->getJson('/api/v1/master/tindakan/summary')->assertUnauthorized();
    $this->postJson('/api/v1/master/tindakan', [
        'kode' => '01.6',
        'nama_en' => 'Diagnostic ultrasound of heart',
        'nama_id' => 'Ultrasonografi diagnostik jantung',
        'kategori' => 'Pemeriksaan diagnostik',
    ])->assertUnauthorized();
    $this->getJson('/api/v1/master/tindakan/1')->assertUnauthorized();
    $this->putJson('/api/v1/master/tindakan/1', [
        'nama_id' => 'Ultrasonografi jantung Updated',
    ])->assertUnauthorized();
    $this->patchJson('/api/v1/master/tindakan/1/status', ['is_active' => false])->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());

    $created = $this->postJson('/api/v1/master/tindakan', [
        'kode' => '01.6',
        'nama_en' => 'Diagnostic ultrasound of heart',
        'nama_id' => 'Ultrasonografi diagnostik jantung',
        'kategori' => 'Pemeriksaan diagnostik',
    ])->assertCreated()->json('data');

    Gate::before(fn () => false);

    $this->getJson('/api/v1/master/tindakan')->assertForbidden();
    $this->getJson('/api/v1/master/tindakan/summary')->assertForbidden();
    $this->postJson('/api/v1/master/tindakan', [
        'kode' => '00.01',
        'nama_en' => 'Therapeutic ultrasound of vessels of head and neck',
        'nama_id' => 'ultrasonografi terapeutik pembuluh kepala dan leher',
        'kategori' => 'Prosedur dan intervensi tidak diklasifikasikan di tempat lain',
    ])->assertForbidden();
    $this->getJson("/api/v1/master/tindakan/{$created['id']}")->assertForbidden();
    $this->putJson("/api/v1/master/tindakan/{$created['id']}", [
        'nama_id' => 'Ultrasonografi jantung Updated',
    ])->assertForbidden();
    $this->patchJson("/api/v1/master/tindakan/{$created['id']}/status", ['is_active' => false])->assertForbidden();
});

test('creates tindakan with unique kode and validates required fields', function () {
    Sanctum::actingAs(User::factory()->create());

    $first = $this->postJson('/api/v1/master/tindakan', [
        'kode' => '01.6',
        'nama_en' => 'Diagnostic ultrasound of heart',
        'nama_id' => 'Ultrasonografi diagnostik jantung',
        'kategori' => 'Pemeriksaan diagnostik',
    ])->assertCreated();

    $second = $this->postJson('/api/v1/master/tindakan', [
        'kode' => '00.01',
        'nama_en' => 'Therapeutic ultrasound of vessels of head and neck',
        'nama_id' => 'ultrasonografi terapeutik pembuluh kepala dan leher',
        'kategori' => 'Prosedur dan intervensi tidak diklasifikasikan di tempat lain',
    ])->assertCreated();

    expect($first->json('data.kode'))->toBe('01.6')
        ->and($first->json('data.is_active'))->toBeTrue()
        ->and($second->json('data.kode'))->toBe('00.01');

    $id = $first->json('data.id');

    $this->getJson("/api/v1/master/tindakan/{$id}")
        ->assertOk()
        ->assertJsonPath('data.kode', '01.6')
        ->assertJsonPath('data.nama_id', 'Ultrasonografi diagnostik jantung')
        ->assertJsonPath('data.kategori', 'Pemeriksaan diagnostik');

    $this->putJson("/api/v1/master/tindakan/{$id}", [
        'kode' => '99.99',
        'nama_id' => 'Ultrasonografi jantung Updated',
        'kategori' => 'Pemeriksaan',
    ])->assertOk()
        ->assertJsonPath('data.kode', '01.6')
        ->assertJsonPath('data.nama_id', 'Ultrasonografi jantung Updated')
        ->assertJsonPath('data.kategori', 'Pemeriksaan');
});

test('validates required fields, max lengths, and disallows permanent delete', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/master/tindakan', [
        'kode' => '',
        'nama_en' => '',
        'nama_id' => '',
        'kategori' => '',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode', 'nama_en', 'nama_id', 'kategori']);

    $this->postJson('/api/v1/master/tindakan', [
        'kode' => str_repeat('X', 11),
        'nama_en' => str_repeat('X', 256),
        'nama_id' => str_repeat('X', 256),
        'kategori' => str_repeat('X', 151),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode', 'nama_en', 'nama_id', 'kategori']);

    $created = $this->postJson('/api/v1/master/tindakan', [
        'kode' => '99.99',
        'nama_en' => 'Other procedure',
        'nama_id' => 'Prosedur lain',
        'kategori' => 'Lainnya',
    ])->assertCreated();

    $id = $created->json('data.id');

    $this->putJson("/api/v1/master/tindakan/{$id}", [
        'kode' => '',
        'nama_en' => '',
        'nama_id' => '',
        'kategori' => '',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode', 'nama_en', 'nama_id', 'kategori']);

    $this->deleteJson("/api/v1/master/tindakan/{$id}")
        ->assertMethodNotAllowed();
});

test('supports search, kategori filter, status filter, pagination, status toggle, and accurate summary counts', function () {
    Sanctum::actingAs(User::factory()->create());

    $t1 = $this->postJson('/api/v1/master/tindakan', [
        'kode' => '01.6',
        'nama_en' => 'Diagnostic ultrasound of heart',
        'nama_id' => 'Ultrasonografi diagnostik jantung',
        'kategori' => 'Pemeriksaan diagnostik',
        'is_active' => true,
    ])->assertCreated()->json('data');

    $t2 = $this->postJson('/api/v1/master/tindakan', [
        'kode' => '00.01',
        'nama_en' => 'Therapeutic ultrasound of vessels',
        'nama_id' => 'ultrasonografi terapeutik pembuluh',
        'kategori' => 'Prosedur dan intervensi tidak diklasifikasikan di tempat lain',
        'is_active' => true,
    ])->assertCreated()->json('data');

    $t3 = $this->postJson('/api/v1/master/tindakan', [
        'kode' => '37.22',
        'nama_en' => 'Left heart cardiac catheterization',
        'nama_id' => 'Kateterisasi jantung kiri',
        'kategori' => 'Operasi sistem kardiovaskular',
        'is_active' => false,
    ])->assertCreated()->json('data');

    $this->getJson('/api/v1/master/tindakan/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    $this->getJson('/api/v1/master/tindakan?search=01.6')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $t1['id']);

    $this->getJson('/api/v1/master/tindakan?search=ultrasonografi')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/v1/master/tindakan?kategori=Pemeriksaan diagnostik')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $t1['id']);

    $this->getJson('/api/v1/master/tindakan?is_active=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $t3['id']);

    $page1 = $this->getJson('/api/v1/master/tindakan?per_page=2&page=1')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('summary.total', 3)
        ->assertJsonPath('summary.aktif', 2)
        ->assertJsonPath('summary.nonaktif', 1);

    expect($page1->json('links.next'))->not->toBeNull();

    $this->getJson('/api/v1/master/tindakan?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->patchJson("/api/v1/master/tindakan/{$t1['id']}/status", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson("/api/v1/master/tindakan/{$t3['id']}/status")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    $this->getJson('/api/v1/master/tindakan/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 3,
            'aktif' => 2,
            'nonaktif' => 1,
        ]);

    expect(Tindakan::query()->count())->toBe(3);
});
