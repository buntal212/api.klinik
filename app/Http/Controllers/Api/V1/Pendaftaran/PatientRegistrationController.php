<?php

namespace App\Http\Controllers\Api\V1\Pendaftaran;

use App\Http\Controllers\Controller;
use App\Models\Master\Pegawai;
use App\Models\Master\Pendidikan;
use App\Models\Master\Poli;
use App\Models\Master\SistemBayar;
use App\Models\Pendaftaran\Patient;
use App\Models\Pendaftaran\PatientVisit;
use App\Support\AgeCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatientRegistrationController extends Controller
{
    /** Kolom identitas yang perubahannya diaudit. */
    private const AUDITED_FIELDS = ['nik', 'name', 'gender', 'birth_place', 'birth_date'];

    /** Kolom data induk pasien yang disalin menjadi snapshot kunjungan. */
    private const SNAPSHOT_MAP = [
        'name' => 'patient_name',
        'nik' => 'patient_nik',
        'ihs_number' => 'patient_ihs_number',
        'gender' => 'patient_gender',
        'birth_date' => 'patient_birth_date',
        'birth_place' => 'patient_birth_place',
        'phone' => 'patient_phone',
        'email' => 'patient_email',
        'address' => 'patient_address',
        'rt' => 'patient_rt',
        'rw' => 'patient_rw',
        'province_id' => 'patient_province_id',
        'regency_id' => 'patient_regency_id',
        'district_id' => 'patient_district_id',
        'village_id' => 'patient_village_id',
        'postal_code' => 'patient_postal_code',
        'religion' => 'patient_religion',
        'occupation' => 'patient_occupation',
        'education' => 'patient_education',
        'marital_status' => 'patient_marital_status',
        'citizenship' => 'patient_citizenship',
        'responsible_person' => 'patient_responsible_person',
        'responsible_person_relation' => 'patient_responsible_person_relation',
        'responsible_person_phone' => 'patient_responsible_person_phone',
    ];

    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Patient::class);
        $doctors = Pegawai::query()
            ->where('is_active', true)
            ->whereExists(function (QueryBuilder $query): void {
                $query->from('pegawai_profesi')
                    ->join('master_profesis', 'master_profesis.id', '=', 'pegawai_profesi.profesi_id')
                    ->whereColumn('pegawai_profesi.pegawai_id', 'pegawais.id')
                    ->where('master_profesis.nama', 'like', '%dokter%');
            })
            ->orderBy('nama')
            ->get(['id', 'kode_pegawai', 'nama', 'gelar_depan', 'gelar_belakang']);

        return response()->json([
            'polis' => Poli::query()->where('is_active', true)->orderBy('nama_poli')->get(['id', 'kode_poli', 'nama_poli']),
            'doctors' => $doctors->map(fn ($p) => ['id' => $p->id, 'name' => $p->namaLengkap()]),
            'payers' => SistemBayar::query()->where('is_active', true)->orderBy('nama_sistem_bayar')->get(['id', 'nama_sistem_bayar', 'jenis']),
            'education' => Pendidikan::query()->where('is_active', true)->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Patient::class);
        $data = $request->validate(['query' => 'required|string|min:2|max:100']);
        $term = trim($data['query']);

        $patients = Patient::query()->where(function ($q) use ($term): void {
            $q->where('medical_record_number', $term)
                ->orWhere('name', 'like', '%'.$term.'%');

            if (preg_match('/^\d{16}$/', $term)) {
                $q->orWhere('nik', $term);
            }

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $term)) {
                $q->orWhereDate('birth_date', $term);
            }
        })->orderBy('name')->limit(20)->get();

        return response()->json(['data' => $patients->map(fn (Patient $p) => $this->patientSummary($p))]);
    }

    public function show(Patient $patient): JsonResponse
    {
        Gate::authorize('view', $patient);

        return response()->json(['data' => $this->patientPayload($patient)]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Patient::class);
        $data = $request->validate($this->rules());
        $patientData = $data['patient'];
        $visitData = $data['visit'];
        $patientId = $data['patient_id'] ?? null;

        if (CarbonImmutable::parse($patientData['birth_date'])->gt(CarbonImmutable::parse($visitData['visit_date']))) {
            throw ValidationException::withMessages(['patient.birth_date' => 'Tanggal lahir harus sebelum atau sama dengan tanggal kunjungan.']);
        }

        $this->validateMasters($visitData);

        if ($patientId === null && ! empty($patientData['nik'])) {
            $this->ensureNikIsFree($patientData['nik'], null);
        }

        try {
            $visit = DB::transaction(function () use ($patientId, $patientData, $visitData, $request): PatientVisit {
                $patient = $patientId !== null ? Patient::query()->lockForUpdate()->findOrFail($patientId) : null;

                if (! empty($patientData['nik'])) {
                    $this->ensureNikIsFree($patientData['nik'], $patient?->id);
                }

                $visitDate = CarbonImmutable::parse($visitData['visit_date']);

                if ($patient === null) {
                    // Pasien baru: master dibuat, lalu snapshot kunjungan memakai data yang sama.
                    $patient = Patient::create([
                        ...$patientData,
                        'medical_record_number' => $this->nextMedicalRecordNumber($visitDate),
                    ]);
                    $snapshot = $patientData;
                } elseif ($request->boolean('update_master')) {
                    $before = $patient->only(self::AUDITED_FIELDS);
                    $patient->fill($patientData)->save();
                    $after = $patient->fresh()->only(self::AUDITED_FIELDS);
                    $this->recordIdentityAudit($patient, $before, $after, $request->user()->id);
                }

                // Umur di data induk selalu dihitung ulang dari tanggal lahir.
                // Umur ini turunan, bukan data identitas, jadi tidak diaudit.
                $currentAge = AgeCalculator::current($patient->birth_date) ?? ['years' => 0, 'months' => 0, 'days' => 0];
                $patient->forceFill([
                    'age_years' => $currentAge['years'],
                    'age_months' => $currentAge['months'],
                    'age_days' => $currentAge['days'],
                ])->save();

                // Snapshot selalu memakai kondisi yang diisi/dikonfirmasi petugas pada kunjungan ini.
                $snapshot = $patientData;

                $payer = SistemBayar::findOrFail($visitData['sistem_bayar_id']);
                $age = AgeCalculator::between($patientData['birth_date'], $visitDate) ?? ['years' => 0, 'months' => 0, 'days' => 0];

                $visit = PatientVisit::create([
                    'visit_number' => 'KJ-'.$visitDate->format('Ymd').'-'.$this->nextDailyVisitNumber($visitDate),
                    'patient_id' => $patient->id,
                    'visit_date' => $visitDate->toDateString(),
                    'registration_time' => $visitData['registration_time'],
                    'encounter_start' => $visitDate->format('Y-m-d').' '.$visitData['registration_time'],
                    'visit_type' => $visitData['visit_type'],
                    'visit_method' => $visitData['visit_method'],
                    'poli_id' => $visitData['poli_id'],
                    'practitioner_id' => $visitData['practitioner_id'],
                    'sistem_bayar_id' => $payer->id,
                    'insurance_type' => $payer->jenis,
                    'insurance_number' => $visitData['insurance_number'] ?? null,
                    'referral_number' => $visitData['referral_number'] ?? null,
                    'chief_complaint' => $visitData['chief_complaint'] ?? null,
                    'created_by' => $request->user()->id,
                    ...$this->snapshotData($snapshot, $age),
                ]);

                return $visit->load(['patient', 'poli', 'practitioner', 'payer']);
            });
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '19'], true)) {
                throw ValidationException::withMessages(['patient.nik' => 'NIK ini sudah terdaftar pada pasien lain. Pilih pasien yang sudah ada.']);
            }
            throw $exception;
        }

        return response()->json(['message' => 'Pendaftaran kunjungan berhasil disimpan.', 'data' => $visit], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'update_master' => ['sometimes', 'boolean'],
            'patient' => ['required', 'array'],
            'patient.nik' => ['required', 'digits:16'],
            'patient.ihs_number' => ['sometimes', 'digits:16', 'nullable'],
            'patient.name' => ['required', 'string', 'max:255'],
            'patient.gender' => ['required', Rule::in(['male', 'female', 'other', 'unknown'])],
            'patient.birth_place' => ['nullable', 'string', 'max:150'],
            'patient.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'patient.marital_status' => ['nullable', Rule::in(['unmarried', 'married', 'divorced', 'widowed', 'unknown'])],
            'patient.citizenship' => ['nullable', 'string', 'max:30'],
            'patient.religion' => ['nullable', 'string', 'max:50'],
            'patient.occupation' => ['nullable', 'string', 'max:100'],
            'patient.education' => ['nullable', 'string', 'max:100'],
            'patient.phone' => ['nullable', 'string', 'max:40'],
            'patient.email' => ['nullable', 'email', 'max:255'],
            'patient.address' => ['nullable', 'string', 'max:2000'],
            'patient.rt' => ['nullable', 'string', 'max:5'],
            'patient.rw' => ['nullable', 'string', 'max:5'],
            'patient.province_id' => ['nullable', 'exists:provinsi,kode'],
            'patient.regency_id' => ['nullable', 'exists:kabupaten,kode'],
            'patient.district_id' => ['nullable', 'exists:kecamatan,kode'],
            'patient.village_id' => ['nullable', 'exists:kelurahan,kode'],
            'patient.postal_code' => ['nullable', 'string', 'max:10'],
            'patient.responsible_person' => ['nullable', 'string', 'max:255'],
            'patient.responsible_person_relation' => ['nullable', 'string', 'max:50'],
            'patient.responsible_person_phone' => ['nullable', 'string', 'max:40'],
            'visit' => ['required', 'array'],
            'visit.visit_date' => ['required', 'date', 'before_or_equal:today'],
            'visit.registration_time' => ['required', 'date_format:H:i'],
            'visit.visit_type' => ['required', Rule::in(['new', 'follow_up', 'other'])],
            'visit.visit_method' => ['required', Rule::in(['walk_in', 'referral', 'emergency', 'other'])],
            'visit.poli_id' => ['required', 'integer', 'exists:poli,id'],
            'visit.practitioner_id' => ['required', 'integer', 'exists:pegawais,id'],
            'visit.sistem_bayar_id' => ['required', 'integer', 'exists:sistem_bayar,id'],
            'visit.insurance_number' => ['nullable', 'string', 'max:100'],
            'visit.referral_number' => ['nullable', 'string', 'max:100'],
            'visit.chief_complaint' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $visitData
     */
    private function validateMasters(array $visitData): void
    {
        if (! Poli::query()->whereKey($visitData['poli_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['visit.poli_id' => 'Poli yang dipilih tidak aktif.']);
        }

        $doctor = Pegawai::query()->whereKey($visitData['practitioner_id'])->where('is_active', true)
            ->whereExists(function (QueryBuilder $query): void {
                $query->from('pegawai_profesi')
                    ->join('master_profesis', 'master_profesis.id', '=', 'pegawai_profesi.profesi_id')
                    ->whereColumn('pegawai_profesi.pegawai_id', 'pegawais.id')
                    ->where('master_profesis.nama', 'like', '%dokter%');
            })->exists();
        if (! $doctor) {
            throw ValidationException::withMessages(['visit.practitioner_id' => 'Pilih dokter aktif yang terdaftar pada master pegawai.']);
        }

        if (! SistemBayar::query()->whereKey($visitData['sistem_bayar_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['visit.sistem_bayar_id' => 'Jenis pembiayaan yang dipilih tidak aktif.']);
        }
    }

    private function ensureNikIsFree(string $nik, ?int $ignorePatientId): void
    {
        $exists = Patient::withTrashed()->where('nik', $nik)
            ->when($ignorePatientId !== null, fn ($q) => $q->whereKeyNot($ignorePatientId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['patient.nik' => 'NIK ini sudah terdaftar pada pasien lain. Pilih pasien yang sudah ada.']);
        }
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function recordIdentityAudit(Patient $patient, array $before, array $after, int $userId): void
    {
        $changes = [];
        foreach ($before as $field => $value) {
            $old = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
            $new = $after[$field] instanceof \DateTimeInterface ? $after[$field]->format('Y-m-d') : $after[$field];
            if ((string) $old !== (string) $new) {
                $changes[$field] = ['before' => $old, 'after' => $new];
            }
        }

        if ($changes === []) {
            return;
        }

        DB::table('patient_identity_audits')->insert([
            'patient_id' => $patient->id,
            'changed_by' => $userId,
            'changes' => Crypt::encryptString(json_encode($changes, JSON_THROW_ON_ERROR)),
            'changed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $patient
     * @param  array{years: int, months: int, days: int}  $age
     * @return array<string, mixed>
     */
    private function snapshotData(array $patient, array $age): array
    {
        $snapshot = [];
        foreach (self::SNAPSHOT_MAP as $source => $target) {
            $snapshot[$target] = $patient[$source] ?? null;
        }

        return [...$snapshot, 'age_years' => $age['years'], 'age_months' => $age['months'], 'age_days' => $age['days']];
    }

    private function nextMedicalRecordNumber(CarbonImmutable $date): string
    {
        $year = $date->format('Y');
        $key = 'MR-'.$year;
        $number = $this->nextSequence('patient_code_sequences', 'sequence_key', $key);

        return $key.'-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    private function nextDailyVisitNumber(CarbonImmutable $date): string
    {
        return str_pad((string) $this->nextSequence('patient_visit_code_sequences', 'visit_date', $date->format('Ymd')), 6, '0', STR_PAD_LEFT);
    }

    private function nextSequence(string $table, string $column, string $key): int
    {
        DB::table($table)->insertOrIgnore([$column => $key, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $row = DB::table($table)->where($column, $key)->lockForUpdate()->first();
        $number = $row->last_number + 1;
        DB::table($table)->where('id', $row->id)->update(['last_number' => $number, 'updated_at' => now()]);

        return $number;
    }

    /**
     * @return array<string, mixed>
     */
    private function patientSummary(Patient $patient): array
    {
        $age = AgeCalculator::current($patient->birth_date);

        return [
            'id' => $patient->id,
            'medical_record_number' => $patient->medical_record_number,
            'name' => $patient->name,
            'gender' => $patient->gender,
            'birth_date' => $patient->birth_date?->toDateString(),
            'birth_place' => $patient->birth_place,
            'nik_masked' => $this->maskNik($patient->nik),
            'current_age' => AgeCalculator::label($age),
            'current_age_parts' => $age,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function patientPayload(Patient $patient): array
    {
        $payload = $this->patientSummary($patient);
        $payload['patient'] = [
            'nik' => $patient->nik,
            'marital_status' => $patient->marital_status,
            'citizenship' => $patient->citizenship,
            'religion' => $patient->religion,
            'occupation' => $patient->occupation,
            'education' => $patient->education,
            'phone' => $patient->phone,
            'email' => $patient->email,
            'address' => $patient->address,
            'rt' => $patient->rt,
            'rw' => $patient->rw,
            'province_id' => $patient->province_id,
            'regency_id' => $patient->regency_id,
            'district_id' => $patient->district_id,
            'village_id' => $patient->village_id,
            'postal_code' => $patient->postal_code,
            'responsible_person' => $patient->responsible_person,
            'responsible_person_relation' => $patient->responsible_person_relation,
            'responsible_person_phone' => $patient->responsible_person_phone,
        ];

        return $payload;
    }

    private function maskNik(?string $nik): ?string
    {
        if ($nik === null || $nik === '') {
            return null;
        }

        return str_repeat('•', max(strlen($nik) - 4, 0)).substr($nik, -4);
    }
}
