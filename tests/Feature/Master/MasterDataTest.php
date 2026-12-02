<?php

use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Pendidikan;
use App\Models\Master\Profesi;
use App\Models\Master\StatusKepegawaian;
use App\Models\Master\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

dataset('master_endpoints', [
    'profesi' => ['/api/v1/master/profesi', Profesi::class, 'profesi_ids'],
    'jabatan' => ['/api/v1/master/jabatan', Jabatan::class, 'jabatan_ids'],
    'unit-kerja' => ['/api/v1/master/unit-kerja', UnitKerja::class, 'unit_kerja_ids'],
    'status-kepegawaian' => ['/api/v1/master/status-kepegawaian', StatusKepegawaian::class, 'status_kepegawaian_id'],
    'pendidikan' => ['/api/v1/master/pendidikan', Pendidikan::class, 'pendidikan_id'],
]);

test('master supporting endpoints require authentication', function (string $endpoint) {
    $this->getJson($endpoint)->assertUnauthorized();
    $this->postJson($endpoint, ['kode' => 'K1', 'nama' => 'Nama'])->assertUnauthorized();
})->with('master_endpoints');

test('master supporting CRUD validates unique kode and supports search/filter', function (string $endpoint, string $modelClass) {
    Sanctum::actingAs(User::factory()->create());

    $created = $this->postJson($endpoint, [
        'kode' => 'KODE-01',
        'nama' => 'Item Satu',
        'is_active' => true,
    ])->assertCreated()
        ->assertJsonPath('data.kode', 'KODE-01')
        ->assertJsonPath('data.nama', 'Item Satu')
        ->assertJsonPath('data.is_active', true);

    $id = $created->json('data.id');

    $this->postJson($endpoint, [
        'kode' => 'KODE-01',
        'nama' => 'Duplikat',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['kode']);

    $this->postJson($endpoint, [
        'kode' => 'KODE-02',
        'nama' => 'Item Dua Nonaktif',
        'is_active' => false,
    ])->assertCreated();

    $this->putJson("{$endpoint}/{$id}", [
        'kode' => 'KODE-01',
        'nama' => 'Item Satu Diperbarui',
        'is_active' => true,
    ])->assertOk()
        ->assertJsonPath('data.nama', 'Item Satu Diperbarui');

    $this->getJson("{$endpoint}?active_only=1")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.kode', 'KODE-01');

    $this->getJson("{$endpoint}?search=KODE-02")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.kode', 'KODE-02');
})->with('master_endpoints');

test('master supporting item used by pegawai cannot be deleted and can be deactivated', function (string $endpoint, string $modelClass, string $pegawaiField) {
    Sanctum::actingAs(User::factory()->create());

    $used = $modelClass::query()->create(['kode' => 'USED-01', 'nama' => 'Digunakan', 'is_active' => true]);
    $unused = $modelClass::query()->create(['kode' => 'FREE-01', 'nama' => 'Bebas', 'is_active' => true]);

    $payload = ['nama' => 'Dr. Budi'];
    if (str_ends_with($pegawaiField, '_ids')) {
        $payload[$pegawaiField] = [$used->id];
    } else {
        $payload[$pegawaiField] = $used->id;
    }

    $this->postJson('/api/v1/master/pegawai', $payload)->assertCreated();

    $this->deleteJson("{$endpoint}/{$used->id}")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Data sudah digunakan oleh pegawai dan tidak dapat dihapus. Silakan nonaktifkan data ini.');

    expect($used->fresh()->is_active)->toBeTrue();

    $this->patchJson("{$endpoint}/{$used->id}/nonaktif")
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson("{$endpoint}/{$used->id}/aktif")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    $this->deleteJson("{$endpoint}/{$unused->id}")
        ->assertNoContent();

    expect($modelClass::query()->find($unused->id))->toBeNull();
})->with('master_endpoints');

test('pivot master item used by soft deleted pegawai still blocks deletion', function () {
    Sanctum::actingAs(User::factory()->create());

    $profesi = Profesi::query()->create(['kode' => 'DR', 'nama' => 'Dokter', 'is_active' => true]);
    $pegawai = Pegawai::query()->create([
        'kode_pegawai' => 'PGW-202612-0001',
        'nama' => 'Pegawai Arsip',
        'is_active' => false,
    ]);
    $pegawai->profesi()->attach($profesi->id);
    $pegawai->delete();

    $this->deleteJson("/api/v1/master/profesi/{$profesi->id}")
        ->assertUnprocessable();
});
