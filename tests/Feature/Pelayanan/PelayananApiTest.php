<?php

use App\Models\Master\Diagnosa;
use App\Models\Master\Obat;
use App\Models\Master\Pegawai;
use App\Models\Master\Poli;
use App\Models\Master\Profesi;
use App\Models\Master\SistemBayar;
use App\Models\Master\Tarif;
use App\Models\Master\Tindakan;
use App\Models\Pendaftaran\Patient;
use App\Models\Pendaftaran\PatientVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function preparePelayanan(): array
{
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $poli = Poli::create(['kode_poli' => 'POL-01', 'nama_poli' => 'Poli Umum', 'is_active' => true]);
    $payer = SistemBayar::create(['kode_sistem_bayar' => 'BPJS', 'nama_sistem_bayar' => 'BPJS', 'jenis' => 'bpjs', 'is_active' => true]);

    $profesi = Profesi::create(['kode' => 'DOK', 'nama' => 'Dokter Umum', 'is_active' => true]);
    $pegawai = Pegawai::create(['kode_pegawai' => 'DOK001', 'nama' => 'Dr. Contoh', 'is_active' => true]);
    $pegawai->profesi()->attach($profesi->id);

    $diagnosa = Diagnosa::create(['kode' => 'J00', 'nama_en' => 'Cataract', 'nama_id' => 'Catara', 'kategori' => 'Penyakit umum']);
    $tindakan = Tindakan::create(['kode' => '99001', 'nama_en' => 'Examination', 'nama_id' => 'Periksa', 'kategori' => 'Periksa']);
    $obat = Obat::create(['kode_kfa' => 'KFA001', 'nama_obat' => 'Paracetamol', 'jenis' => 'Umum', 'satuan' => 'tablet', 'harga' => 10000]);
    $tarif = Tarif::create(['kode_tarif' => 'TR-001', 'nama_tarif' => 'Konsultasi', 'jenis' => 'Konsultasi', 'harga' => 50000]);

    return [
        'user' => $user,
        'poli_id' => $poli->id,
        'payer_id' => $payer->id,
        'practitioner_id' => $pegawai->id,
        'diagnosa_id' => $diagnosa->id,
        'tindakan_id' => $tindakan->id,
        'obat_id' => $obat->id,
        'tarif_id' => $tarif->id,
    ];
}

function createPelayananVisit(array $masters, string $status = 'planned'): PatientVisit
{
    static $counter = 0;
    $counter++;

    $patient = Patient::create([
        'medical_record_number' => 'MR-2026-'.str_pad((string) $counter, 6, '0', STR_PAD_LEFT),
        'nik' => '317403010581000'.$counter,
        'name' => 'Ibu Siti',
        'gender' => 'F',
        'birth_date' => '1981-05-08',
        'phone' => '081234567890',
    ]);

    return PatientVisit::create([
        'visit_number' => 'KJ-20261219-'.str_pad((string) $counter, 5, '0', STR_PAD_LEFT),
        'patient_id' => $patient->id,
        'visit_date' => '2026-12-19',
        'registration_time' => '09:00',
        'encounter_start' => '2026-12-19 09:00:00',
        'visit_type' => 'rutin',
        'visit_method' => 'walk-in',
        'poli_id' => $masters['poli_id'],
        'practitioner_id' => $masters['practitioner_id'],
        'sistem_bayar_id' => $masters['payer_id'],
        'insurance_type' => 'bpjs',
        'chief_complaint' => 'Sakit kepala',
        'created_by' => $masters['user']->id,
        'registration_status' => 'confirmed',
        'encounter_status' => $status,
    ]);
}

test('lists visits with pagination and filters', function () {
    $masters = preparePelayanan();
    createPelayananVisit($masters);
    createPelayananVisit($masters, 'finished');

    $response = $this->getJson('/api/v1/pelayanan/kunjungan?per_page=10')
        ->assertOk();

    $response->assertJsonPath('meta.total', 2)
        ->assertJsonCount(2, 'data');
});

test('filters list by date range visit_date_from and visit_date_to', function () {
    $masters = preparePelayanan();

    $inRange = createPelayananVisit($masters);
    $inRange->visit_date = '2026-12-15';
    $inRange->save();

    $beforeRange = createPelayananVisit($masters, 'finished');
    $beforeRange->visit_date = '2026-12-01';
    $beforeRange->save();

    $response = $this->getJson('/api/v1/pelayanan/kunjungan?visit_date_from=2026-12-10&visit_date_to=2026-12-20&per_page=10')
        ->assertOk();

    $response->assertJsonPath('meta.total', 1)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.visit_number', $inRange->visit_number);
});

test('returns summary alongside list so frontend cards stay in sync with filters', function () {
    $masters = preparePelayanan();
    createPelayananVisit($masters, 'planned');
    createPelayananVisit($masters, 'finished');

    $response = $this->getJson('/api/v1/pelayanan/kunjungan?per_page=10')
        ->assertOk();

    $response->assertJsonPath('summary.total', 2)
        ->assertJsonPath('summary.planned', 1)
        ->assertJsonPath('summary.finished', 1)
        ->assertJsonPath('meta.total', 2);
});

test('summary counts visits per encounter status', function () {
    $masters = preparePelayanan();
    createPelayananVisit($masters, 'planned');
    createPelayananVisit($masters, 'in-progress');
    createPelayananVisit($masters, 'finished');

    $response = $this->getJson('/api/v1/pelayanan/kunjungan/summary')
        ->assertOk();

    $response->assertJsonPath('data.total', 3)
        ->assertJsonPath('data.arrived', 1)
        ->assertJsonPath('data.in_progress', 1)
        ->assertJsonPath('data.finished', 1);
});

test('shows a visit with its examination, diagnoses, procedures and prescriptions', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters);

    $visit->examination()->create([
        'vital_signs' => ['systolic' => 120, 'diastolic' => 80, 'heart_rate' => 78],
        'subjective' => 'Sakit kepala',
        'objective' => 'Stabil',
        'assessment' => 'Efusio',
        'plan' => 'Istirahat',
        'examined_by' => $masters['user']->id,
        'examined_at' => now(),
    ]);

    $visit->diagnoses()->create([
        'diagnosa_id' => $masters['diagnosa_id'],
        'jenis' => 'primer',
    ]);

    $visit->procedures()->create([
        'tindakan_id' => $masters['tindakan_id'],
        'tarif_id' => $masters['tarif_id'],
        'jumlah' => 1,
        'harga' => 50000,
    ]);

    $visit->prescriptions()->create([
        'obat_id' => $masters['obat_id'],
        'jumlah' => 10,
        'aturan_pakai' => '3 x 1 tablet setelah makan',
        'harga' => 0,
    ]);

    $response = $this->getJson('/api/v1/pelayanan/kunjungan/'.$visit->id)
        ->assertOk();

    $response->assertJsonPath('data.examination.vital_signs.systolic', 120)
        ->assertJsonPath('data.diagnoses.0.diagnosa_id', $masters['diagnosa_id'])
        ->assertJsonPath('data.procedures.0.tindakan_id', $masters['tindakan_id'])
        ->assertJsonPath('data.prescriptions.0.obat_id', $masters['obat_id'])
        ->assertJsonPath('data.prescriptions.0.aturan_pakai', '3 x 1 tablet setelah makan');
});

test('updates encounter status and sets timestamps', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $this->patchJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/status', [
        'encounter_status' => 'finished',
    ])->assertOk();

    $visit->refresh();
    expect($visit->encounter_status)->toBe('finished')
        ->and($visit->encounter_end)->not->toBeNull();
});

test('rejects invalid encounter status', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $this->patchJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/status', [
        'encounter_status' => 'unknown-status',
    ])->assertStatus(422);
});

test('saves examination and replaces diagnoses, procedures and prescriptions', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    // Existing content that should be replaced.
    $visit->diagnoses()->create(['diagnosa_id' => $masters['diagnosa_id'], 'jenis' => 'primer']);
    $visit->procedures()->create([
        'tindakan_id' => $masters['tindakan_id'],
        'tarif_id' => $masters['tarif_id'],
        'jumlah' => 1,
        'harga' => 50000,
    ]);
    $visit->prescriptions()->create([
        'obat_id' => $masters['obat_id'],
        'jumlah' => 5,
        'aturan_pakai' => '1 x 1 tablet pagi',
        'harga' => 0,
    ]);

    $response = $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/pemeriksaan', [
        'vital_signs' => ['systolic' => 130, 'diastolic' => 85, 'heart_rate' => 90, 'temperature' => 37.5, 'respiratory_rate' => 20, 'spo2' => 98, 'weight' => 70, 'height' => 170],
        'subjective' => 'Demam dan batuk',
        'objective' => 'Ronki basah',
        'assessment' => 'ISPA',
        'plan' => 'Antibiotik',
        'diagnoses' => [['diagnosa_id' => $masters['diagnosa_id'], 'jenis' => 'primer', 'catatan' => null]],
        'procedures' => [['tindakan_id' => $masters['tindakan_id'], 'tarif_id' => $masters['tarif_id'], 'jumlah' => 2]],
        'prescriptions' => [['obat_id' => $masters['obat_id'], 'jumlah' => 20, 'aturan_pakai' => '3 x 1 tablet setiap 8 jam', 'catatan' => null]],
        'finish_encounter' => true,
    ])->assertOk();

    $response->assertJsonPath('data.encounter_status', 'finished');

    // Replacements removed old rows and inserted new ones.
    expect($visit->fresh()->diagnoses()->count())->toBe(1)
        ->and($visit->fresh()->procedures()->first()->jumlah)->toBe(2)
        ->and($visit->fresh()->prescriptions()->count())->toBe(1)
        ->and($visit->fresh()->prescriptions()->first()->jumlah)->toBe(20);
});

test('returns full nested shape in list so frontend renders all fields', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'finished');

    $visit->forceFill([
        'age_years' => 45,
        'age_months' => 3,
        'age_days' => 12,
        'patient_phone' => '081234567890',
        'patient_address' => 'Jl. Contoh No. 1',
        'chief_complaint' => 'Sakit kepala',
        'patient_nik' => '3174030105810001',
    ])->save();

    $visit->examination()->create([
        'vital_signs' => ['systolic' => 120, 'diastolic' => 80, 'heart_rate' => 78],
        'subjective' => 'Sakit kepala',
        'objective' => 'Stabil',
        'assessment' => 'Efusio',
        'plan' => 'Istirahat',
        'examined_by' => $masters['user']->id,
        'examined_at' => now(),
    ]);

    $response = $this->getJson('/api/v1/pelayanan/kunjungan?per_page=10')
        ->assertOk();

    $row = $response->json('data.0');

    expect($row)
        ->and($row['age_label'])->toBeString()->not->toBeEmpty()
        ->and($row['poli']['nama_poli'])->toBe('Poli Umum')
        ->and($row['practitioner']['name'])->toBeString()->not->toBeEmpty()
        ->and($row['payer']['nama_sistem_bayar'])->toBe('BPJS')
        ->and($row['payer']['jenis'])->toBe('bpjs')
        ->and($row['medical_record_number'])->toBe($visit->patient->medical_record_number)
        ->and($row['patient_name'])->toBe('Ibu Siti')
        ->and($row['chief_complaint'])->toBe('Sakit kepala')
        ->and($row['patient_phone'])->toBe('081234567890')
        ->and($row['patient_nik_masked'])->toBeString()->not->toBeEmpty()
        ->and($row['examination']['examined_at'])->not->toBeNull();
});

test('rejects examination with invalid vital signs', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/pemeriksaan', [
        'vital_signs' => ['systolic' => 500],
    ])->assertStatus(422);
});

test('rejects examination without aturan_pakai', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/pemeriksaan', [
        'prescriptions' => [['obat_id' => $masters['obat_id'], 'jumlah' => 1]],
    ])->assertStatus(422);
});

test('rejects examination with nonexistent diagnosa', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/pemeriksaan', [
        'diagnoses' => [['diagnosa_id' => 999999, 'jenis' => 'primer']],
    ])->assertStatus(422);
});

test('saves asesmen awal and tanda vital partially and transitions visit to in-progress', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $response = $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/asesmen-vital', [
        'chief_complaint' => 'Demam tinggi sejak 3 hari',
        'riwayat_penyakit_sekarang' => 'Demam naik turun disertai batuk',
        'riwayat_penyakit_dahulu' => 'Tidak ada',
        'riwayat_penyakit_keluarga' => 'Hipertensi',
        'riwayat_pengobatan' => 'Paracetamol 500 mg',
        'lama_sakit_hari' => 3,
        'allergies' => [
            [
                'kategori' => 'medication',
                'alergen' => 'Amoxicillin',
                'reaksi' => 'Ruam kulit',
                'keparahan' => 'moderate',
            ],
        ],
        'vital_signs' => [
            'systolic' => 120,
            'diastolic' => 80,
            'heart_rate' => 82,
            'respiratory_rate' => 18,
            'temperature' => 38.2,
            'spo2' => 98,
            'weight' => 70,
            'height' => 170,
        ],
        'kesadaran' => 'Compos Mentis',
        'kd_sadar_bpjs' => '01',
        'lingkar_perut' => 82.5,
        'imt' => 24.22,
    ])->assertOk();

    $response->assertJsonPath('data.encounter_status', 'in-progress')
        ->assertJsonPath('data.chief_complaint', 'Demam tinggi sejak 3 hari')
        ->assertJsonPath('data.examination.allergies.0.alergen', 'Amoxicillin')
        ->assertJsonPath('data.examination.kd_sadar_bpjs', '01')
        ->assertJsonPath('data.examination.lama_sakit_hari', 3);

    expect((float) $response->json('data.examination.lingkar_perut'))->toBe(82.5)
        ->and((float) $response->json('data.examination.imt'))->toBe(24.22);
});

test('saves soap and structured physical exam partially without overwriting vital signs or allergies', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/asesmen-vital', [
        'allergies' => [
            [
                'kategori' => 'medication',
                'alergen' => 'Amoxicillin',
                'reaksi' => 'Ruam',
                'keparahan' => 'moderate',
            ],
        ],
        'vital_signs' => ['systolic' => 125, 'diastolic' => 82],
    ])->assertOk();

    $response = $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/soap', [
        'subjective' => 'Pasien mengeluh batuk kering',
        'objective' => 'Keadaan umum baik',
        'assessment' => 'ISPA akut',
        'plan' => 'Terapi simptomatik',
        'prognosa' => 'Sanam (Sembuh)',
        'pemeriksaan_fisik' => [
            'kepala_leher' => 'Normal',
            'thorax' => 'Vesikuler',
            'abdomen' => 'Supel',
            'ekstremitas' => 'Akral hangat',
            'status_lokalis' => '-',
            'catatan' => 'Stabil',
        ],
    ])->assertOk();

    $response->assertJsonPath('data.examination.subjective', 'Pasien mengeluh batuk kering')
        ->assertJsonPath('data.examination.prognosa', 'Sanam (Sembuh)')
        ->assertJsonPath('data.examination.pemeriksaan_fisik.thorax', 'Vesikuler')
        ->assertJsonPath('data.examination.vital_signs.systolic', 125)
        ->assertJsonPath('data.examination.allergies.0.alergen', 'Amoxicillin');
});

test('saves diagnoses with status_kasus and procedures with auto-filled tarif harga', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $response = $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/diagnosa-tindakan', [
        'diagnoses' => [
            [
                'diagnosa_id' => $masters['diagnosa_id'],
                'jenis' => 'primer',
                'status_kasus' => 'lama',
                'catatan' => 'Kontrol rutin',
            ],
        ],
        'procedures' => [
            [
                'tindakan_id' => $masters['tindakan_id'],
                'tarif_id' => $masters['tarif_id'],
                'jumlah' => 2,
            ],
        ],
    ])->assertOk();

    $response->assertJsonPath('data.diagnoses.0.kode_icd', 'J00')
        ->assertJsonPath('data.diagnoses.0.nama_diagnosa', 'Catara')
        ->assertJsonPath('data.diagnoses.0.status_kasus', 'lama')
        ->assertJsonPath('data.procedures.0.kode_icd9', '99001');

    expect((float) $response->json('data.procedures.0.harga'))->toBe(50000.0);
});

test('saves e-resep with kfa, jenis_resep, dosis, frekuensi, durasi_hari, and rute_pemberian', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $response = $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/resep', [
        'prescriptions' => [
            [
                'obat_id' => $masters['obat_id'],
                'jenis_resep' => 'non_racikan',
                'dosis' => '500 mg',
                'frekuensi' => '3x1',
                'durasi_hari' => 5,
                'rute_pemberian' => 'Oral',
                'jumlah' => 15,
                'aturan_pakai' => '3x1 sesudah makan',
                'catatan' => 'Habiskan bila demam',
            ],
        ],
    ])->assertOk();

    $response->assertJsonPath('data.prescriptions.0.kode_kfa', 'KFA001')
        ->assertJsonPath('data.prescriptions.0.dosis', '500 mg')
        ->assertJsonPath('data.prescriptions.0.durasi_hari', 5)
        ->assertJsonPath('data.prescriptions.0.rute_pemberian', 'Oral');

    expect((float) $response->json('data.prescriptions.0.harga'))->toBe(10000.0);
});

test('creates, updates with result, and deletes lab orders while enforcing visit ownership', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');
    $otherVisit = createPelayananVisit($masters, 'planned');

    $createResponse = $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/order-lab', [
        'jenis' => 'lab',
        'nama_pemeriksaan' => 'Darah Lengkap',
        'kode_loinc' => '58410-2',
        'prioritas' => 'urgent',
        'catatan_klinis' => 'Evaluasi leukosit',
    ])->assertOk();

    $createResponse->assertJsonCount(1, 'data.lab_orders');
    $orderId = $createResponse->json('data.lab_orders.0.id');

    $updateResponse = $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/order-lab', [
        'id' => $orderId,
        'jenis' => 'lab',
        'nama_pemeriksaan' => 'Darah Lengkap',
        'kode_loinc' => '58410-2',
        'prioritas' => 'urgent',
        'status' => 'completed',
        'hasil' => 'Hb 13.5',
        'nilai_rujukan' => '12-16',
        'satuan_hasil' => 'g/dL',
    ])->assertOk();

    $updateResponse->assertJsonPath('data.lab_orders.0.status', 'completed')
        ->assertJsonPath('data.lab_orders.0.hasil', 'Hb 13.5');

    expect($updateResponse->json('data.lab_orders.0.resulted_at'))->not->toBeNull();

    // Enforces visit ownership on delete
    $this->deleteJson('/api/v1/pelayanan/kunjungan/'.$otherVisit->id.'/order-lab/'.$orderId)
        ->assertNotFound();

    $deleteResponse = $this->deleteJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/order-lab/'.$orderId)
        ->assertOk();

    $deleteResponse->assertJsonCount(0, 'data.lab_orders');
});

test('saves edukasi, tindak lanjut, and optional bpjs references then finishes encounter', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'in-progress');

    $response = $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/tindak-lanjut', [
        'edukasi' => 'Minum obat teratur dan perbanyak cairan',
        'status_pulang' => 'kontrol_ulang',
        'kd_status_pulang_bpjs' => '3',
        'tgl_kontrol_ulang' => '2026-12-30',
        'faskes_rujukan' => 'RSUD Contoh',
        'poli_rujukan' => 'Poli Penyakit Dalam',
        'catatan_tindak_lanjut' => 'Bawa hasil lab',
        'no_sep' => '0123R0011226V000001',
        'no_kunjungan_pcare' => 'PCARE-001',
    ])->assertOk();

    $response->assertJsonPath('data.examination.edukasi', 'Minum obat teratur dan perbanyak cairan')
        ->assertJsonPath('data.status_pulang', 'kontrol_ulang')
        ->assertJsonPath('data.kd_status_pulang_bpjs', '3')
        ->assertJsonPath('data.tgl_kontrol_ulang', '2026-12-30')
        ->assertJsonPath('data.faskes_rujukan', 'RSUD Contoh')
        ->assertJsonPath('data.poli_rujukan', 'Poli Penyakit Dalam')
        ->assertJsonPath('data.catatan_tindak_lanjut', 'Bawa hasil lab')
        ->assertJsonPath('data.no_sep', '0123R0011226V000001')
        ->assertJsonPath('data.no_kunjungan_pcare', 'PCARE-001');

    $finishResponse = $this->patchJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/status', [
        'encounter_status' => 'finished',
    ])->assertOk();

    $finishResponse->assertJsonPath('data.encounter_status', 'finished');
    expect($finishResponse->json('data.encounter_end'))->not->toBeNull();
});

test('rejects invalid partial-save payloads with 422', function () {
    $masters = preparePelayanan();
    $visit = createPelayananVisit($masters, 'planned');

    $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/asesmen-vital', [
        'allergies' => [['kategori' => 'invalid', 'alergen' => 'Debu']],
    ])->assertStatus(422);

    $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/order-lab', [
        'jenis' => 'lab',
    ])->assertStatus(422);

    $this->postJson('/api/v1/pelayanan/kunjungan/'.$visit->id.'/tindak-lanjut', [
        'status_pulang' => 'invalid',
    ])->assertStatus(422);
});
