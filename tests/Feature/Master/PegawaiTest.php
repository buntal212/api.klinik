<?php

use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Pendidikan;
use App\Models\Master\Profesi;
use App\Models\Master\StatusKepegawaian;
use App\Models\Master\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('pegawai endpoints require authentication', function () {
    $this->getJson('/api/v1/master/pegawai')->assertUnauthorized();
    $this->getJson('/api/v1/master/pegawai/summary')->assertUnauthorized();
    $this->postJson('/api/v1/master/pegawai', ['nama' => 'Tanpa Auth'])->assertUnauthorized();
});

test('creates pegawai with auto generated sequential kode_pegawai and allows partial identity', function () {
    Sanctum::actingAs(User::factory()->create());

    $first = $this->postJson('/api/v1/master/pegawai', [
        'kode_pegawai' => 'TIDAK-BOLEH-DIPAKAI',
        'nama' => 'Siti Aminah',
    ])->assertCreated();

    $second = $this->postJson('/api/v1/master/pegawai', [
        'nama' => 'Budi Santoso',
    ])->assertCreated();

    $periode = now()->format('Ym');
    expect($first->json('data.kode_pegawai'))->toBe("PGW-{$periode}-0001")
        ->and($second->json('data.kode_pegawai'))->toBe("PGW-{$periode}-0002");
});

test('creates and updates pegawai with multi relations, deduplicates pivots, and validates unique nip/nik', function () {
    Sanctum::actingAs(User::factory()->create());

    $profesi1 = Profesi::query()->create(['kode' => 'DR', 'nama' => 'Dokter', 'is_active' => true]);
    $profesi2 = Profesi::query()->create(['kode' => 'PRW', 'nama' => 'Perawat', 'is_active' => true]);
    $jabatan = Jabatan::query()->create(['kode' => 'KORD', 'nama' => 'Koordinator', 'is_active' => true]);
    $unit1 = UnitKerja::query()->create(['kode' => 'POLI-1', 'nama' => 'Poli Umum', 'is_active' => true]);
    $unit2 = UnitKerja::query()->create(['kode' => 'POLI-2', 'nama' => 'Poli Anak', 'is_active' => true]);
    $status = StatusKepegawaian::query()->create(['kode' => 'TETAP', 'nama' => 'Tetap', 'is_active' => true]);
    $pendidikan = Pendidikan::query()->create(['kode' => 'S1', 'nama' => 'Sarjana', 'is_active' => true]);

    $response = $this->postJson('/api/v1/master/pegawai', [
        'nip' => '199001012020011001',
        'nik' => '3509010101900001',
        'nama' => 'Ahmad Fauzi',
        'gelar_depan' => 'dr.',
        'gelar_belakang' => 'Sp.PD',
        'jenis_kelamin' => 'L',
        'status_kepegawaian_id' => $status->id,
        'pendidikan_id' => $pendidikan->id,
        'profesi_ids' => [$profesi1->id, $profesi2->id],
        'jabatan_ids' => [$jabatan->id],
        'unit_kerja_ids' => [$unit1->id, $unit2->id],
    ])->assertCreated()
        ->assertJsonPath('data.nama_lengkap', 'dr. Ahmad Fauzi, Sp.PD')
        ->assertJsonCount(2, 'data.profesi')
        ->assertJsonCount(1, 'data.jabatan')
        ->assertJsonCount(2, 'data.unit_kerja');

    $pegawaiId = $response->json('data.id');

    $this->postJson('/api/v1/master/pegawai', [
        'nama' => 'Duplikat NIK NIP',
        'nip' => '199001012020011001',
        'nik' => '3509010101900001',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['nip', 'nik']);

    $this->postJson('/api/v1/master/pegawai', [
        'nama' => 'Duplikat Pivot Payload',
        'profesi_ids' => [$profesi1->id, $profesi1->id],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['profesi_ids.0', 'profesi_ids.1']);

    $this->putJson("/api/v1/master/pegawai/{$pegawaiId}", [
        'nip' => '199001012020011001',
        'nik' => '3509010101900001',
        'nama' => 'Ahmad Fauzi Updated',
        'profesi_ids' => [$profesi1->id],
        'jabatan_ids' => [],
        'unit_kerja_ids' => [$unit2->id],
    ])->assertOk()
        ->assertJsonPath('data.nama', 'Ahmad Fauzi Updated')
        ->assertJsonCount(1, 'data.profesi')
        ->assertJsonCount(0, 'data.jabatan')
        ->assertJsonCount(1, 'data.unit_kerja');
});

test('pegawai index omits nik, supports search and relation filters, summarizes counts, and avoids N+1 queries', function () {
    Sanctum::actingAs(User::factory()->create());

    $profesi = Profesi::query()->create(['kode' => 'DR', 'nama' => 'Dokter', 'is_active' => true]);
    $jabatan = Jabatan::query()->create(['kode' => 'DOK', 'nama' => 'Dokter PJ', 'is_active' => true]);
    $unit = UnitKerja::query()->create(['kode' => 'POLI', 'nama' => 'Poli Spesialis', 'is_active' => true]);

    $nakes = $this->postJson('/api/v1/master/pegawai', [
        'nama' => 'Rina Kartika',
        'nip' => 'NIP-001',
        'nik' => '3509010101900099',
        'profesi_ids' => [$profesi->id],
        'jabatan_ids' => [$jabatan->id],
        'unit_kerja_ids' => [$unit->id],
        'is_active' => true,
    ])->assertCreated();

    $nonaktif = $this->postJson('/api/v1/master/pegawai', [
        'nama' => 'Dedi Pratama',
        'nip' => 'NIP-002',
        'is_active' => false,
    ])->assertCreated();

    $this->getJson('/api/v1/master/pegawai/summary')
        ->assertOk()
        ->assertExactJson([
            'total' => 2,
            'aktif' => 1,
            'nonaktif' => 1,
            'tenaga_kesehatan' => 1,
        ]);

    $indexResponse = $this->getJson('/api/v1/master/pegawai')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    expect($indexResponse->json('data.0'))->not->toHaveKey('nik');

    $this->getJson("/api/v1/master/pegawai/{$nakes->json('data.id')}")
        ->assertOk()
        ->assertJsonPath('data.nik', '3509010101900099');

    $this->getJson('/api/v1/master/pegawai?search=NIP-001')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nama', 'Rina Kartika');

    $this->getJson("/api/v1/master/pegawai?profesi_id={$profesi->id}&jabatan_id={$jabatan->id}&unit_kerja_id={$unit->id}&is_active=1")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $nakes->json('data.id'));

    $this->patchJson("/api/v1/master/pegawai/{$nakes->json('data.id')}/nonaktif")
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    $this->patchJson("/api/v1/master/pegawai/{$nonaktif->json('data.id')}/aktif")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson('/api/v1/master/pegawai')->assertOk();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect(count($queries))->toBeLessThanOrEqual(8);
});

test('pegawai photo is stored privately on local disk and requires authentication to access', function () {
    Storage::fake('local');
    Sanctum::actingAs(User::factory()->create());

    $response = $this->post('/api/v1/master/pegawai', [
        'nama' => 'Pegawai Foto',
        'foto' => UploadedFile::fake()->image('avatar.jpg'),
    ], ['Accept' => 'application/json'])->assertCreated()
        ->assertJsonPath('data.has_foto', true);

    $pegawai = Pegawai::query()->findOrFail($response->json('data.id'));
    Storage::disk('local')->assertExists($pegawai->foto);

    $this->get("/api/v1/master/pegawai/{$pegawai->id}/foto")
        ->assertOk();

    auth()->guard('sanctum')->forgetUser();
    $this->app['auth']->forgetGuards();

    $this->getJson("/api/v1/master/pegawai/{$pegawai->id}/foto")
        ->assertUnauthorized();
});
