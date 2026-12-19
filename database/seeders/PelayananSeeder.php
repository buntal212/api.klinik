<?php

namespace Database\Seeders;

use App\Models\Master\Diagnosa;
use App\Models\Master\Obat;
use App\Models\Master\Pegawai;
use App\Models\Master\Poli;
use App\Models\Master\SistemBayar;
use App\Models\Master\Tarif;
use App\Models\Master\Tindakan;
use App\Models\Pelayanan\VisitDiagnosis;
use App\Models\Pelayanan\VisitExamination;
use App\Models\Pelayanan\VisitPrescription;
use App\Models\Pelayanan\VisitProcedure;
use App\Models\Pendaftaran\Patient;
use App\Models\Pendaftaran\PatientVisit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PelayananSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('patient_visits') || PatientVisit::query()->exists()) {
            return;
        }

        $poliIds = Poli::query()->orderBy('id')->pluck('id');
        $practitionerIds = Pegawai::query()->where('is_active', true)->orderBy('id')->pluck('id');
        $payerIds = SistemBayar::query()->orderBy('id')->pluck('id');
        $diagnosaIds = Diagnosa::query()->orderBy('id')->pluck('id');
        $tindakanIds = Tindakan::query()->orderBy('id')->pluck('id');
        $obatIds = Obat::query()->orderBy('id')->pluck('id');

        if ($poliIds->isEmpty()) {
            $poliIds = $this->createDefaultPoli();
        }
        if ($practitionerIds->isEmpty()) {
            $practitionerIds = $this->createDefaultPegawai();
        }
        if ($payerIds->isEmpty()) {
            $payerIds = $this->createDefaultSistemBayar();
        }
        if ($diagnosaIds->isEmpty() || $tindakanIds->isEmpty() || $obatIds->isEmpty()) {
            return;
        }

        $patients = [
            ['nik' => '3174030105810001', 'name' => 'Ibu Siti Aminah', 'gender' => 'F', 'birth_place' => 'Tangerang',
                'birth_date' => '1981-05-08', 'phone' => '081234567890', 'occupation' => 'Ibu Rumah Tangga',
                'education' => 'SMA', 'religion' => 'Islam', 'marital_status' => 'married',
                'insurance_type' => 'puskesmas', 'payment_type' => 'puskesmas'],
            ['nik' => '3174081212810002', 'name' => 'Bapak Budi Santoso', 'gender' => 'L', 'birth_place' => 'Jakarta',
                'birth_date' => '1981-12-12', 'phone' => '081345678901', 'occupation' => 'Pegawai Swasta',
                'education' => 'S1', 'religion' => 'Islam', 'marital_status' => 'married',
                'insurance_type' => 'bpjs', 'payment_type' => 'bpjs'],
            ['nik' => '3174150703810003', 'name' => 'Ani Wijaya', 'gender' => 'F', 'birth_place' => 'Bogor',
                'birth_date' => '2015-07-03', 'phone' => '081355566677', 'occupation' => 'Pelajar',
                'education' => 'SD', 'religion' => 'Islam', 'marital_status' => 'belum_menikah',
                'insurance_type' => 'bayar sendiri', 'payment_type' => 'privat'],
            ['nik' => '3174220919810004', 'name' => 'Bapak Darma Lestari', 'gender' => 'L', 'birth_place' => 'Tangerang',
                'birth_date' => '1981-09-19', 'phone' => '081277788899', 'occupation' => 'Petani',
                'education' => 'S1', 'religion' => 'Islam', 'marital_status' => 'married',
                'insurance_type' => 'bpjs', 'payment_type' => 'bpjs'],
            ['nik' => '3174301111810005', 'name' => 'Ibu Dewi Ramadhani', 'gender' => 'F', 'birth_place' => 'Depok',
                'birth_date' => '1981-11-11', 'phone' => '081288899900', 'occupation' => 'Guru',
                'education' => 'S1', 'religion' => 'Islam', 'marital_status' => 'married',
                'insurance_type' => 'bpjs', 'payment_type' => 'bpjs'],
            ['nik' => '3174310205810006', 'name' => 'Bapak Eko Prasetyo', 'gender' => 'L', 'birth_place' => 'Cikarang',
                'birth_date' => '1981-02-05', 'phone' => '081399911122', 'occupation' => 'Kuliner',
                'education' => 'D3', 'religion' => 'Islam', 'marital_status' => 'married',
                'insurance_type' => 'privat', 'payment_type' => 'privat'],
            ['nik' => '3174380627810007', 'name' => 'Ibu Fitri Handayani', 'gender' => 'F', 'birth_place' => 'Tangerang',
                'birth_date' => '1981-06-27', 'phone' => '081311122233', 'occupation' => 'Pekerja Kantor',
                'education' => 'SMA', 'religion' => 'Islam', 'marital_status' => 'duda',
                'insurance_type' => 'bpjs', 'payment_type' => 'bpjs'],
            ['nik' => '3174451212810008', 'name' => 'Bapak Gatot Prasetyo', 'gender' => 'L', 'birth_place' => 'Karawang',
                'birth_date' => '1981-12-21', 'phone' => '081244455566', 'occupation' => 'Petani',
                'education' => 'SMA', 'religion' => 'Islam', 'marital_status' => 'married',
                'insurance_type' => 'bpjs', 'payment_type' => 'bpjs'],
        ];

        $encounters = [
            ['vital_signs' => ['systolic' => 120, 'diastolic' => 80, 'heart_rate' => 78, 'temperature' => 36.6, 'respiratory_rate' => 18, 'spo2' => 98, 'weight' => 58, 'height' => 160],
                'subjective' => 'Sakit kepala berlangsung 2 hari, disertai pusing.',
                'objective' => 'Leher kaku, no meningismus. Tanda vital stabil.',
                'assessment' => 'Sakit kepala efusio.',
                'plan' => 'Istirahat, minum air cukup, kontrol ulang 3 hari.',
                'jenis' => 'rutin', 'cara_masuk' => 'walk-in',
                'tindakan' => [['tindakan_id' => $tindakanIds[0], 'tarif_id' => null, 'jumlah' => 1],
                    ['tindakan_id' => $tindakanIds[1], 'tarif_id' => null, 'jumlah' => 1]],
                'obat' => [['obat_id' => $obatIds[0], 'jumlah' => 10, 'aturan_pakai' => '3 x 1 tablet setelah makan', 'catatan' => null]],
                'diagnosa' => [['diagnosa_id' => $diagnosaIds[0], 'jenis' => 'primer'], ['diagnosa_id' => $diagnosaIds[1], 'jenis' => 'sekunder']],
                'status' => 'finished'],
            ['vital_signs' => ['systolic' => 145, 'diastolic' => 92, 'heart_rate' => 88, 'temperature' => 38.5, 'respiratory_rate' => 20, 'spo2' => 97, 'weight' => 72, 'height' => 170],
                'subjective' => 'Batuk berdahak dan demam 38,5 derajat sejak 2 hari.',
                'objective' => 'Thorak: vesikular cahaya, ada ronki basah.',
                'assessment' => 'ISPA probable.',
                'plan' => 'Antibiotik, simetron, kontrol 5 hari.',
                'jenis' => 'rutin', 'cara_masuk' => 'walk-in',
                'tindakan' => [['tindakan_id' => $tindakanIds[2], 'tarif_id' => null, 'jumlah' => 1]],
                'obat' => [['obat_id' => $obatIds[1], 'jumlah' => 3, 'aturan_pakai' => '3 x 1 tablet setiap 8 jam', 'catatan' => null],
                    ['obat_id' => $obatIds[2], 'jumlah' => 1, 'aturan_pakai' => '2 x 1 tablet setelah makan', 'catatan' => 'sesuai berat badan']],
                'diagnosa' => [['diagnosa_id' => $diagnosaIds[2], 'jenis' => 'primer']],
                'status' => 'finished'],
            ['vital_signs' => ['systolic' => 110, 'diastolic' => 70, 'heart_rate' => 95, 'temperature' => 37, 'respiratory_rate' => 22, 'spo2' => 96, 'weight' => 18, 'height' => 100],
                'subjective' => 'Anak batuk pilek dan demam ringan, makan berkurang.',
                'objective' => 'Muka merah, no kering laring dan trakea.',
                'assessment' => 'Faringitis akut ringan.',
                'plan' => 'Tubuh hangat, minum banyak, kontrol setelah 3 hari.',
                'jenis' => 'rutin', 'cara_masuk' => 'rujukan',
                'tindakan' => [['tindakan_id' => $tindakanIds[3], 'tarif_id' => null, 'jumlah' => 1]],
                'obat' => [['obat_id' => $obatIds[3], 'jumlah' => 10, 'aturan_pakai' => '3 x 1 tablet setelah makan', 'catatan' => null]],
                'diagnosa' => [['diagnosa_id' => $diagnosaIds[3], 'jenis' => 'primer']],
                'status' => 'finished'],
            ['vital_signs' => ['systolic' => 128, 'diastolic' => 84, 'heart_rate' => 76, 'temperature' => 36.5, 'respiratory_rate' => 18, 'spo2' => 99, 'weight' => 68, 'height' => 175],
                'subjective' => 'Nyeri ulu hati setelah makan, belerang.',
                'objective' => 'Abdomen: lunak, ada nyeri ringan di omentum.',
                'assessment' => 'Dispepsia fungsional.',
                'plan' => 'Antasida, hindari makanan pedas, kontrol 1 minggu.',
                'jenis' => 'rutin', 'cara_masuk' => 'walk-in',
                'tindakan' => [['tindakan_id' => $tindakanIds[4], 'tarif_id' => null, 'jumlah' => 1]],
                'obat' => [['obat_id' => $obatIds[4], 'jumlah' => 30, 'aturan_pakai' => '1 x 1 tablet pagi', 'catatan' => null]],
                'diagnosa' => [['diagnosa_id' => $diagnosaIds[4], 'jenis' => 'primer']],
                'status' => 'finished'],
            ['vital_signs' => ['systolic' => 150, 'diastolic' => 96, 'heart_rate' => 84, 'temperature' => 36.7, 'respiratory_rate' => 18, 'spo2' => 98, 'weight' => 80, 'height' => 165],
                'subjective' => 'Dingin kaki dan sering jenuh sejak beberapa minggu.',
                'objective' => 'Takikardia ringan, muara',
                'assessment' => 'Hipertensi esensial fase 1.',
                'plan' => 'Obat antihipertensi, kontrol tiap bulan.',
                'jenis' => 'rutin', 'cara_masuk' => 'walk-in',
                'tindakan' => [['tindakan_id' => $tindakanIds[5], 'tarif_id' => null, 'jumlah' => 1]],
                'obat' => [['obat_id' => $obatIds[5], 'jumlah' => 20, 'aturan_pakai' => '2 x 1 tablet setelah makan', 'catatan' => null]],
                'diagnosa' => [['diagnosa_id' => $diagnosaIds[5], 'jenis' => 'primer']],
                'status' => 'finished'],
            ['vital_signs' => ['systolic' => 118, 'diastolic' => 76, 'heart_rate' => 82, 'temperature' => 36.6, 'respiratory_rate' => 18, 'spo2' => 99, 'weight' => 70, 'height' => 172],
                'subjective' => 'Nyeri sendi lutut kanan saat naik tangga.',
                'objective' => 'Lutut: edema ringan, nyeri pada gerakan.',
                'assessment' => 'Artrosis lutut ringan.',
                'plan' => 'Terapi fisik, minum obat anti nyeri, kontrol 2 minggu.',
                'jenis' => 'rutin', 'cara_masuk' => 'walk-in',
                'tindakan' => [['tindakan_id' => $tindakanIds[6], 'tarif_id' => null, 'jumlah' => 1]],
                'obat' => [['obat_id' => $obatIds[6], 'jumlah' => 1, 'aturan_pakai' => '3 x 1 tablet setiap 6 jam', 'catatan' => null]],
                'diagnosa' => [['diagnosa_id' => $diagnosaIds[6], 'jenis' => 'primer']],
                'status' => 'in-progress'],
            ['vital_signs' => ['systolic' => 124, 'diastolic' => 78, 'heart_rate' => 74, 'temperature' => 37.2, 'respiratory_rate' => 20, 'spo2' => 98, 'weight' => 62, 'height' => 158],
                'subjective' => 'Pusing dan lemas, berkeringat berlebihan.',
                'objective' => 'Abdomen: lunak. Analisa darah: Hb 11,2.',
                'assessment' => 'Anemia ringan.',
                'plan' => 'Sumber besi, kontrol Hb dalam 2 minggu.',
                'jenis' => 'rutin', 'cara_masuk' => 'walk-in',
                'tindakan' => [['tindakan_id' => $tindakanIds[7], 'tarif_id' => null, 'jumlah' => 1]],
                'obat' => [['obat_id' => $obatIds[7], 'jumlah' => 1, 'aturan_pakai' => '2 x 1 tablet setelah makan', 'catatan' => null]],
                'diagnosa' => [['diagnosa_id' => $diagnosaIds[0], 'jenis' => 'primer']],
                'status' => 'arrived'],
            ['vital_signs' => ['systolic' => 120, 'diastolic' => 80, 'heart_rate' => 70, 'temperature' => 36.4, 'respiratory_rate' => 16, 'spo2' => 99, 'weight' => 55, 'height' => 150],
                'subjective' => 'Batuk kering dan sesak saat aktivitas berat.',
                'objective' => 'Thorak: dasar paru normal.',
                'assessment' => 'Refluks gastroesophageal.',
                'plan' => 'Hindari makan malam berat, kontrol 1 bulan.',
                'jenis' => 'rutin', 'cara_masuk' => 'rujukan',
                'tindakan' => [['tindakan_id' => $tindakanIds[0], 'tarif_id' => null, 'jumlah' => 1],
                    ['tindakan_id' => $tindakanIds[1], 'tarif_id' => null, 'jumlah' => 1]],
                'obat' => [['obat_id' => $obatIds[0], 'jumlah' => 10, 'aturan_pakai' => '3 x 1 tablet setelah makan', 'catatan' => null]],
                'diagnosa' => [['diagnosa_id' => $diagnosaIds[1], 'jenis' => 'primer']],
                'status' => 'planned'],
        ];

        foreach ($patients as $index => $patientData) {
            $visitDate = Carbon::today()
                ->subDays($index)
                ->addDays(1);

            $medicalRecordNumber = $this->nextMedicalRecordNumber($visitDate);

            $patient = Patient::query()->updateOrCreate(
                ['nik' => $patientData['nik']],
                [
                    'medical_record_number' => $medicalRecordNumber,
                    'name' => $patientData['name'],
                    'gender' => $patientData['gender'],
                    'birth_place' => $patientData['birth_place'],
                    'birth_date' => $patientData['birth_date'],
                    'phone' => $patientData['phone'],
                    'occupation' => $patientData['occupation'],
                    'education' => $patientData['education'],
                    'religion' => $patientData['religion'],
                    'marital_status' => $patientData['marital_status'],
                ]
            );

            $payer = SistemBayar::query()->where('jenis', $patientData['payment_type'])->first() ?? $payerIds->first();

            $encounter = $encounters[$index % count($encounters)];

            $visit = PatientVisit::query()->create([
                'visit_number' => 'KJ-'.$visitDate->format('Ymd').'-000'.($index + 1),
                'patient_id' => $patient->id,
                'visit_date' => $visitDate->toDateString(),
                'registration_time' => '09:'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'encounter_start' => $visitDate->format('Y-m-d').' 09:'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'encounter_end' => $encounter['status'] === 'finished'
                    ? $visitDate->format('Y-m-d').' 10:'.str_pad((string) ($index + 30), 2, '0', STR_PAD_LEFT)
                    : null,
                'visit_type' => $index % 3 === 0 ? 'darurat' : 'rutin',
                'visit_method' => $encounter['cara_masuk'] === 'rujukan' ? 'rujukan' : 'walk-in',
                'poli_id' => $poliIds->first(),
                'practitioner_id' => $practitionerIds->first(),
                'sistem_bayar_id' => $payer->id,
                'created_by' => $this->ensureSeederUser(),
                'insurance_type' => $payer->jenis,
                'chief_complaint' => $encounter['subjective'],
                'registration_status' => 'confirmed',
                'encounter_status' => $encounter['status'],
                'patient_name' => $patient->name,
                'patient_nik' => $patient->nik,
                'patient_gender' => $patient->gender,
                'patient_birth_date' => $patient->birth_date->toDateString(),
                'patient_birth_place' => $patient->birth_place,
                'patient_phone' => $patient->phone,
                'patient_address' => $patient->address ?? 'Jl. Contoh No. 1',
                'patient_religion' => $patient->religion,
                'patient_occupation' => $patient->occupation,
                'patient_education' => $patient->education,
                'patient_marital_status' => $patient->marital_status,
                'patient_citizenship' => 'Indonesia',
            ]);

            VisitExamination::query()->create([
                'patient_visit_id' => $visit->id,
                'vital_signs' => $encounter['vital_signs'],
                'subjective' => $encounter['subjective'],
                'objective' => $encounter['objective'],
                'assessment' => $encounter['assessment'],
                'plan' => $encounter['plan'],
                'examined_by' => $visit->created_by,
                'examined_at' => $encounter['status'] === 'finished'
                    ? $visit->encounter_start?->addMinutes(20)
                    : null,
            ]);

            foreach ($encounter['diagnosa'] as $diag) {
                VisitDiagnosis::query()->create([
                    'patient_visit_id' => $visit->id,
                    'diagnosa_id' => $diag['diagnosa_id'],
                    'jenis' => $diag['jenis'],
                ]);
            }

            foreach ($encounter['tindakan'] as $proc) {
                VisitProcedure::query()->create([
                    'patient_visit_id' => $visit->id,
                    'tindakan_id' => $proc['tindakan_id'],
                    'tarif_id' => $proc['tarif_id'],
                    'jumlah' => $proc['jumlah'],
                    'harga' => Tarif::query()->whereKey($proc['tarif_id'])->value('harga') ?? 0,
                ]);
            }

            foreach ($encounter['obat'] as $rx) {
                VisitPrescription::query()->create([
                    'patient_visit_id' => $visit->id,
                    'obat_id' => $rx['obat_id'],
                    'jumlah' => $rx['jumlah'],
                    'aturan_pakai' => $rx['aturan_pakai'],
                    'catatan' => $rx['catatan'],
                    'harga' => $rx['harga'] ?? 0,
                ]);
            }
        }
    }

    private function createDefaultPoli(): Collection
    {
        $polis = [
            ['kode_poli' => 'UMUM', 'nama_poli' => 'Poli Umum', 'kode_bpjs' => '1', 'kode_satu_sehat' => '1', 'deskripsi' => 'Poli Umum', 'is_active' => true],
            ['kode_poli' => 'GIGI', 'nama_poli' => 'Poli Gigi', 'kode_bpjs' => '2', 'kode_satu_sehat' => '2', 'deskripsi' => 'Poli Gigi', 'is_active' => true],
            ['kode_poli' => 'ANAK', 'nama_poli' => 'Poli Anak', 'kode_bpjs' => '3', 'kode_satu_sehat' => '3', 'deskripsi' => 'Poli Anak', 'is_active' => true],
            ['kode_poli' => 'KANDUNGAN', 'nama_poli' => 'Poli Kebidanan & Kandungan', 'kode_bpjs' => '4', 'kode_satu_sehat' => '4', 'deskripsi' => 'Poli Kebidanan & Kandungan', 'is_active' => true],
        ];

        foreach ($polis as $poli) {
            Poli::query()->updateOrCreate(['kode_poli' => $poli['kode_poli']], $poli);
        }

        return Poli::query()->orderBy('id')->pluck('id');
    }

    private function createDefaultPegawai(): Collection
    {
        $pegawais = [
            ['kode_pegawai' => 'DOK001', 'nip' => '198001012005011001', 'nik' => '3174010101800001', 'nama' => 'Dr. Andi Wijaya', 'gelar_depan' => 'Dr.', 'gelar_belakang' => 'Sp.PD', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Jakarta', 'tanggal_lahir' => '1980-01-01', 'agama' => 'Islam', 'status_pernikahan' => 'married', 'no_hp' => '081234567890', 'email' => 'dokter.andi@klinik.local', 'alamat' => 'Jl. Dokter No. 1', 'rt' => '001', 'rw' => '002', 'kelurahan' => 'Kelurahan A', 'kecamatan' => 'Kecamatan A', 'kabupaten' => 'Jakarta Pusat', 'provinsi' => 'DKI Jakarta', 'kode_pos' => '10110', 'tanggal_masuk' => '2010-01-01', 'is_active' => true],
            ['kode_pegawai' => 'DOK002', 'nip' => '198502022008012002', 'nik' => '3174020202850002', 'nama' => 'Dr. Budi Santoso', 'gelar_depan' => 'Dr.', 'gelar_belakang' => 'Sp.A', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '1985-02-02', 'agama' => 'Islam', 'status_pernikahan' => 'married', 'no_hp' => '081345678901', 'email' => 'dokter.budi@klinik.local', 'alamat' => 'Jl. Dokter No. 2', 'rt' => '001', 'rw' => '002', 'kelurahan' => 'Kelurahan B', 'kecamatan' => 'Kecamatan B', 'kabupaten' => 'Bandung', 'provinsi' => 'Jawa Barat', 'kode_pos' => '40111', 'tanggal_masuk' => '2012-03-15', 'is_active' => true],
            ['kode_pegawai' => 'DOK003', 'nip' => '199003032010011003', 'nik' => '3174030303900003', 'nama' => 'Dr. Citra Dewi', 'gelar_depan' => 'Dr.', 'gelar_belakang' => 'Sp.OG', 'jenis_kelamin' => 'F', 'tempat_lahir' => 'Surabaya', 'tanggal_lahir' => '1990-03-03', 'agama' => 'Islam', 'status_pernikahan' => 'married', 'no_hp' => '081456789012', 'email' => 'dokter.citra@klinik.local', 'alamat' => 'Jl. Dokter No. 3', 'rt' => '001', 'rw' => '002', 'kelurahan' => 'Kelurahan C', 'kecamatan' => 'Kecamatan C', 'kabupaten' => 'Surabaya', 'provinsi' => 'Jawa Timur', 'kode_pos' => '60112', 'tanggal_masuk' => '2015-07-20', 'is_active' => true],
        ];

        foreach ($pegawais as $pegawai) {
            Pegawai::query()->updateOrCreate(['kode_pegawai' => $pegawai['kode_pegawai']], $pegawai);
        }

        return Pegawai::query()->where('is_active', true)->orderBy('id')->pluck('id');
    }

    private function createDefaultSistemBayar(): Collection
    {
        $payers = [
            ['kode_sistem_bayar' => 'BPJS', 'nama_sistem_bayar' => 'BPJS Kesehatan', 'jenis' => 'bpjs', 'kode_bpjs' => '1', 'deskripsi' => 'BPJS Kesehatan', 'is_active' => true],
            ['kode_sistem_bayar' => 'PUSKESMAS', 'nama_sistem_bayar' => 'Puskesmas', 'jenis' => 'puskesmas', 'kode_bpjs' => '2', 'deskripsi' => 'Puskesmas', 'is_active' => true],
            ['kode_sistem_bayar' => 'PRIVAT', 'nama_sistem_bayar' => 'Privat / Bayar Sendiri', 'jenis' => 'privat', 'kode_bpjs' => '3', 'deskripsi' => 'Privat / Bayar Sendiri', 'is_active' => true],
            ['kode_sistem_bayar' => 'ASKES', 'nama_sistem_bayar' => 'Asuransi Kesehatan', 'jenis' => 'asuransi', 'kode_bpjs' => '4', 'deskripsi' => 'Asuransi Kesehatan', 'is_active' => true],
            ['kode_sistem_bayar' => 'PERUSAHAAN', 'nama_sistem_bayar' => 'Perusahaan', 'jenis' => 'perusahaan', 'kode_bpjs' => '5', 'deskripsi' => 'Perusahaan', 'is_active' => true],
        ];

        foreach ($payers as $payer) {
            SistemBayar::query()->updateOrCreate(['kode_sistem_bayar' => $payer['kode_sistem_bayar']], $payer);
        }

        return SistemBayar::query()->orderBy('id')->pluck('id');
    }

    private function ensureSeederUser(): int
    {
        $user = User::query()->where('email', 'sasa@udumbara-informatika.local')->first()
            ?? User::query()->orderBy('id')->first();

        return $user?->id ?? 1;
    }

    private function nextMedicalRecordNumber(Carbon $date): string
    {
        $year = $date->format('Y');
        $key = 'MR-'.$year;
        $number = $this->nextSequence('patient_code_sequences', 'sequence_key', $key);

        return $key.'-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    private function nextSequence(string $table, string $column, string $key): int
    {
        DB::table($table)->insertOrIgnore([$column => $key, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $row = DB::table($table)->where($column, $key)->lockForUpdate()->first();
        $number = $row->last_number + 1;
        DB::table($table)->where('id', $row->id)->update(['last_number' => $number, 'updated_at' => now()]);

        return $number;
    }
}
