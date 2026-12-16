<?php

use App\Models\Master\Pegawai;
use App\Models\Master\Poli;
use App\Models\Master\Profesi;
use App\Models\Master\SistemBayar;
use App\Models\Pendaftaran\Patient;
use App\Models\Pendaftaran\PatientVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('requires authentication for master pasien and riwayat pendaftaran endpoints', function () {
    $this->getJson('/api/v1/pendaftaran/pasien')->assertUnauthorized();
    $this->getJson('/api/v1/pendaftaran/kunjungan')->assertUnauthorized();
});

test('lists patients with filters and masked nik', function () {
    Sanctum::actingAs(User::factory()->create());

    Patient::create([
        'medical_record_number' => 'MR-2026-000001',
        'nik' => '3201010101010001',
        'name' => 'Budi Santoso',
        'gender' => 'male',
        'birth_date' => '1990-05-10',
        'active' => true,
    ]);

    Patient::create([
        'medical_record_number' => 'MR-2026-000002',
        'nik' => '3201010101010002',
        'name' => 'Siti Aminah',
        'gender' => 'female',
        'birth_date' => '1995-08-20',
        'active' => false,
    ]);

    $response = $this->getJson('/api/v1/pendaftaran/pasien?search=Budi')
        ->assertOk()
        ->assertJsonPath('summary.total', 2)
        ->assertJsonPath('summary.aktif', 1)
        ->assertJsonPath('summary.nonaktif', 1);

    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.name'))->toBe('Budi Santoso')
        ->and($response->json('data.0.nik_masked'))->toEndWith('0001')
        ->and($response->json('data.0'))->not->toHaveKey('nik');
});

test('lists and shows visit registration history with filters', function () {
    Sanctum::actingAs(User::factory()->create());

    $poli = Poli::create(['kode_poli' => 'POL-01', 'nama_poli' => 'Poli Umum', 'is_active' => true]);
    $payer = SistemBayar::create(['kode_sistem_bayar' => 'BYR-01', 'nama_sistem_bayar' => 'Mandiri', 'jenis' => 'Mandiri', 'is_active' => true]);
    $profesi = Profesi::create(['kode' => 'DOK', 'nama' => 'Dokter Umum', 'is_active' => true]);
    $dokter = Pegawai::create(['kode_pegawai' => 'PGW-01', 'nama' => 'Dokter Contoh', 'is_active' => true]);
    $dokter->profesi()->attach($profesi->id);

    $patient = Patient::create([
        'medical_record_number' => 'MR-2026-000001',
        'nik' => '3201010101010001',
        'name' => 'Budi Santoso',
        'gender' => 'male',
        'birth_date' => '1990-05-10',
        'active' => true,
    ]);

    $visit = PatientVisit::create([
        'visit_number' => 'KJ-20261216-000001',
        'patient_id' => $patient->id,
        'visit_date' => '2026-12-16',
        'registration_time' => '09:15',
        'visit_type' => 'new',
        'visit_method' => 'walk_in',
        'poli_id' => $poli->id,
        'practitioner_id' => $dokter->id,
        'sistem_bayar_id' => $payer->id,
        'registration_status' => 'registered',
        'encounter_status' => 'arrived',
        'patient_name' => 'Budi Santoso',
        'patient_nik' => '3201010101010001',
        'patient_gender' => 'male',
        'patient_birth_date' => '1990-05-10',
        'age_years' => 36,
        'age_months' => 7,
        'age_days' => 6,
        'chief_complaint' => 'Demam ringan',
    ]);

    $this->getJson('/api/v1/pendaftaran/kunjungan?search=KJ-20261216-000001&poli_id='.$poli->id)
        ->assertOk()
        ->assertJsonPath('summary.total', 1)
        ->assertJsonPath('data.0.visit_number', 'KJ-20261216-000001')
        ->assertJsonPath('data.0.poli.nama_poli', 'Poli Umum');

    $this->getJson('/api/v1/pendaftaran/kunjungan/'.$visit->id)
        ->assertOk()
        ->assertJsonPath('data.snapshot.chief_complaint', 'Demam ringan')
        ->assertJsonPath('data.snapshot.patient_nik_masked', '••••••••••••0001');
});
