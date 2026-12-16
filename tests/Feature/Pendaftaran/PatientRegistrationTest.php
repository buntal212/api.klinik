<?php

use App\Models\Master\Pegawai;
use App\Models\Master\Poli;
use App\Models\Master\Profesi;
use App\Models\Master\SistemBayar;
use App\Models\Pendaftaran\Patient;
use App\Models\Pendaftaran\PatientVisit;
use App\Models\User;
use App\Support\AgeCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * @param  array<string, int>  $masters
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function registrationPayload(array $masters, array $overrides = []): array
{
    return array_replace_recursive([
        'patient' => [
            'nik' => '3201010101010099',
            'name' => 'Pasien Contoh',
            'gender' => 'female',
            'birth_place' => 'Kota Contoh',
            'birth_date' => '2000-01-31',
            'phone' => '081234567890',
            'email' => 'pasien@example.test',
            'religion' => 'Islam',
            'occupation' => 'Guru',
            'education' => 'SMA',
            'address' => 'Jalan Mawar',
        ],
        'visit' => [
            'visit_date' => '2026-06-15',
            'registration_time' => '09:30',
            'visit_type' => 'new',
            'visit_method' => 'walk_in',
            'poli_id' => $masters['poli_id'],
            'practitioner_id' => $masters['practitioner_id'],
            'sistem_bayar_id' => $masters['sistem_bayar_id'],
        ],
    ], $overrides);
}

/**
 * @return array<string, int>
 */
function prepareRegistration(): array
{
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $poli = Poli::create(['kode_poli' => 'POL-01', 'nama_poli' => 'Poli Umum', 'is_active' => true]);
    $payer = SistemBayar::create(['kode_sistem_bayar' => 'BYR-01', 'nama_sistem_bayar' => 'Mandiri', 'jenis' => 'Mandiri', 'is_active' => true]);
    $profesi = Profesi::create(['kode' => 'DOK', 'nama' => 'Dokter Umum', 'is_active' => true]);
    $pegawai = Pegawai::create(['kode_pegawai' => 'PGW-01', 'nama' => 'Dokter Contoh', 'is_active' => true]);
    $pegawai->profesi()->attach($profesi->id);

    return [
        'poli_id' => $poli->id,
        'practitioner_id' => $pegawai->id,
        'sistem_bayar_id' => $payer->id,
    ];
}

test('registers a patient with NIK and stores a calendar age snapshot on the visit', function () {
    $masters = prepareRegistration();

    $response = $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters))->assertCreated();
    $visit = $response->json('data');

    expect($visit['visit_number'])->toStartWith('KJ-20260615-')
        ->and($visit['patient']['medical_record_number'])->toStartWith('MR-2026-')
        ->and($visit['patient_name'])->toBe('Pasien Contoh')
        ->and($visit['patient_phone'])->toBe('081234567890')
        ->and($visit['patient_education'])->toBe('SMA')
        ->and($visit['age_years'])->toBe(26)
        ->and($visit['age_months'])->toBe(4)
        ->and($visit['age_days'])->toBe(15)
        ->and(Patient::query()->count())->toBe(1)
        ->and(PatientVisit::query()->count())->toBe(1);

    expect(Patient::query()->first()->only(['nik', 'phone', 'education']))->toMatchArray([
        'nik' => '3201010101010099',
        'phone' => '081234567890',
        'education' => 'SMA',
    ]);

    // Umur terkini juga disimpan di data induk pasien.
    $currentAge = AgeCalculator::current('2000-01-31');
    expect(Patient::query()->first())->age_years->toBe($currentAge['years'])
        ->age_months->toBe($currentAge['months'])
        ->age_days->toBe($currentAge['days']);
});

test('rejects an empty or invalid NIK and a birth date in the future', function () {
    $masters = prepareRegistration();

    $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters, ['patient' => ['nik' => '']]))
        ->assertUnprocessable()->assertJsonValidationErrors(['patient.nik']);

    $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters, ['patient' => ['nik' => '123']]))
        ->assertUnprocessable()->assertJsonValidationErrors(['patient.nik']);

    $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters, ['patient' => ['birth_date' => '2027-01-01']]))
        ->assertUnprocessable()->assertJsonValidationErrors(['patient.birth_date']);

    expect(Patient::query()->count())->toBe(0);
});

test('prevents a duplicate NIK', function () {
    $masters = prepareRegistration();
    Patient::create([
        'medical_record_number' => 'MR-2026-000001',
        'nik' => '3201010101010001',
        'name' => 'Pasien Lama',
        'gender' => 'male',
        'birth_date' => '1980-01-01',
    ]);

    $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters, ['patient' => ['nik' => '3201010101010001']]))
        ->assertUnprocessable()->assertJsonValidationErrors(['patient.nik']);

    expect(Patient::query()->count())->toBe(1);
});

test('updating the master keeps the first visit snapshot and records an identity audit', function () {
    $masters = prepareRegistration();
    $first = $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters))->assertCreated()->json('data');
    $patientId = $first['patient']['id'];

    $second = $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters, [
        'patient_id' => $patientId,
        'update_master' => true,
        'patient' => ['name' => 'Pasien Pindah', 'address' => 'Bangil'],
        'visit' => ['visit_date' => '2026-06-20'],
    ]))->assertCreated()->json('data');

    expect($second['visit_number'])->not->toBe($first['visit_number'])
        ->and($second['patient_name'])->toBe('Pasien Pindah')
        ->and($second['patient_address'])->toBe('Bangil')
        ->and(PatientVisit::query()->find($first['id'])->patient_name)->toBe('Pasien Contoh')
        ->and(PatientVisit::query()->find($first['id'])->patient_address)->toBe('Jalan Mawar')
        ->and(DB::table('patient_identity_audits')->where('patient_id', $patientId)->count())->toBe(1)
        ->and(Patient::query()->find($patientId)->name)->toBe('Pasien Pindah');
});

test('registers an existing patient with a new snapshot and a different payer without touching the master', function () {
    $masters = prepareRegistration();
    $first = $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters))->assertCreated()->json('data');
    $patientId = $first['patient']['id'];

    $this->getJson('/api/v1/pendaftaran/pasien/search?query='.$first['patient']['medical_record_number'])
        ->assertOk()->assertJsonPath('data.0.id', $patientId);

    $asuransi = SistemBayar::create(['kode_sistem_bayar' => 'BYR-02', 'nama_sistem_bayar' => 'Asuransi Contoh', 'jenis' => 'Asuransi', 'is_active' => true]);

    $second = $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters, [
        'patient_id' => $patientId,
        'update_master' => false,
        'patient' => ['name' => 'Nama Sementara', 'occupation' => 'Perawat'],
        'visit' => ['sistem_bayar_id' => $asuransi->id],
    ]))->assertCreated()->json('data');

    expect($second['patient']['id'])->toBe($patientId)
        ->and($second['patient_name'])->toBe('Nama Sementara')
        ->and($second['patient_occupation'])->toBe('Perawat')
        ->and($second['insurance_type'])->toBe('Asuransi')
        ->and(Patient::query()->find($patientId)->name)->toBe('Pasien Contoh')
        ->and(Patient::query()->find($patientId)->occupation)->toBe('Guru')
        ->and(DB::table('patient_identity_audits')->count())->toBe(0);
});

test('show returns the flat patient demographics', function () {
    $masters = prepareRegistration();
    $visit = $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters))->assertCreated()->json('data');

    $this->getJson('/api/v1/pendaftaran/pasien/'.$visit['patient']['id'])
        ->assertOk()
        ->assertJsonPath('data.patient.address', 'Jalan Mawar')
        ->assertJsonPath('data.patient.education', 'SMA')
        ->assertJsonPath('data.patient.nik', null);
});

test('rolls back the patient and visit when the visit insert fails', function () {
    $masters = prepareRegistration();
    DB::listen(function ($query): void {
        if (str_contains(strtolower($query->sql), 'insert into `patient_visits`')) {
            throw new RuntimeException('Forced visit failure');
        }
    });

    $this->postJson('/api/v1/pendaftaran/kunjungan', registrationPayload($masters))->assertServerError();

    expect(Patient::query()->count())->toBe(0)
        ->and(DB::table('patient_visits')->count())->toBe(0);
});
