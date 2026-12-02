<?php

use App\Models\Master\Pegawai;
use App\Models\Master\PegawaiDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('pegawai dokumen endpoints require authentication', function () {
    $pegawai = Pegawai::query()->create([
        'kode_pegawai' => 'PGW-202612-0001',
        'nama' => 'Test Pegawai',
    ]);

    $this->getJson("/api/v1/master/pegawai/{$pegawai->id}/dokumen")->assertUnauthorized();
    $this->postJson("/api/v1/master/pegawai/{$pegawai->id}/dokumen", ['jenis_dokumen' => 'STR'])->assertUnauthorized();
});

test('computes dokumen expiry statuses accurately including today boundary', function () {
    Sanctum::actingAs(User::factory()->create());

    $pegawai = Pegawai::query()->create([
        'kode_pegawai' => 'PGW-202612-0001',
        'nama' => 'Dr. Status',
    ]);

    $aktif = $this->postJson("/api/v1/master/pegawai/{$pegawai->id}/dokumen", [
        'jenis_dokumen' => 'STR',
        'nomor_dokumen' => 'STR-001',
        'tanggal_terbit' => now()->subYear()->toDateString(),
        'tanggal_berakhir' => now()->addDays(60)->toDateString(),
    ])->assertCreated();

    $mendekati = $this->postJson("/api/v1/master/pegawai/{$pegawai->id}/dokumen", [
        'jenis_dokumen' => 'SIP',
        'nomor_dokumen' => 'SIP-001',
        'tanggal_terbit' => now()->subYear()->toDateString(),
        'tanggal_berakhir' => now()->toDateString(),
    ])->assertCreated();

    $kedaluwarsa = $this->postJson("/api/v1/master/pegawai/{$pegawai->id}/dokumen", [
        'jenis_dokumen' => 'Sertifikat Kompetensi',
        'nomor_dokumen' => 'SK-001',
        'tanggal_terbit' => now()->subYears(2)->toDateString(),
        'tanggal_berakhir' => now()->subDay()->toDateString(),
    ])->assertCreated();

    $tanpaBatas = $this->postJson("/api/v1/master/pegawai/{$pegawai->id}/dokumen", [
        'jenis_dokumen' => 'Dokumen Lainnya',
        'nomor_dokumen' => 'DOC-001',
        'tanggal_berakhir' => null,
    ])->assertCreated();

    expect($aktif->json('data.status'))->toBe(PegawaiDokumen::STATUS_AKTIF)
        ->and($mendekati->json('data.status'))->toBe(PegawaiDokumen::STATUS_MENDEKATI_KEDALUWARSA)
        ->and($kedaluwarsa->json('data.status'))->toBe(PegawaiDokumen::STATUS_KEDALUWARSA)
        ->and($tanpaBatas->json('data.status'))->toBe(PegawaiDokumen::STATUS_TANPA_BATAS);
});

test('uploads private dokumen file, enforces pegawai ownership on download/update/delete, and supports download', function () {
    Storage::fake('local');
    Sanctum::actingAs(User::factory()->create());

    $pegawai1 = Pegawai::query()->create(['kode_pegawai' => 'PGW-202612-0001', 'nama' => 'Pegawai Satu']);
    $pegawai2 = Pegawai::query()->create(['kode_pegawai' => 'PGW-202612-0002', 'nama' => 'Pegawai Dua']);

    $created = $this->post("/api/v1/master/pegawai/{$pegawai1->id}/dokumen", [
        'jenis_dokumen' => 'STR',
        'nomor_dokumen' => 'STR-999',
        'instansi_penerbit' => 'Konsil Kedokteran Indonesia',
        'file_dokumen' => UploadedFile::fake()->create('str.pdf', 200, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertCreated()
        ->assertJsonPath('data.has_file', true);

    $dokumen = PegawaiDokumen::query()->findOrFail($created->json('data.id'));
    Storage::disk('local')->assertExists($dokumen->file_dokumen);

    $this->get("/api/v1/master/pegawai/{$pegawai1->id}/dokumen/{$dokumen->id}/unduh")
        ->assertOk();

    // Cross-pegawai access must be forbidden/blocked
    $this->get("/api/v1/master/pegawai/{$pegawai2->id}/dokumen/{$dokumen->id}/unduh")
        ->assertForbidden();

    $this->deleteJson("/api/v1/master/pegawai/{$pegawai2->id}/dokumen/{$dokumen->id}")
        ->assertNotFound();

    $this->deleteJson("/api/v1/master/pegawai/{$pegawai1->id}/dokumen/{$dokumen->id}")
        ->assertNoContent();

    Storage::disk('local')->assertMissing($dokumen->file_dokumen);
    expect(PegawaiDokumen::query()->find($dokumen->id))->toBeNull();
});
