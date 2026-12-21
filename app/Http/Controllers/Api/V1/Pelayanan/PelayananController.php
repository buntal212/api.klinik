<?php

namespace App\Http\Controllers\Api\V1\Pelayanan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelayanan\SaveExaminationRequest;
use App\Http\Requests\Pelayanan\UpdateEncounterStatusRequest;
use App\Models\Master\Obat;
use App\Models\Master\Tarif;
use App\Models\Pendaftaran\PatientVisit;
use App\Support\AgeCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PelayananController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim($request->string('search')->toString());
        $status = $request->string('encounter_status')->toString();
        $poliId = $request->integer('poli_id');
        $visitDateFrom = $request->string('visit_date_from')->toString();
        $visitDateTo = $request->string('visit_date_to')->toString();

        $query = PatientVisit::query()
            ->with([
                'patient:id,medical_record_number,name,gender,birth_date',
                'poli:id,kode_poli,nama_poli',
                'practitioner:id,kode_pegawai,nama,gelar_depan,gelar_belakang',
                'payer:id,kode,nama_sistem_bayar,jenis',
                'examination:id,patient_visit_id,examined_at',
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('visit_number', 'like', "%{$search}%")
                        ->orWhere('patient_name', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn($q) => $q->where('encounter_status', $status))
            ->when($poliId > 0, fn($q) => $q->where('poli_id', $poliId))
            ->when($visitDateFrom !== '', fn($q) => $q->whereDate('visit_date', '>=', $visitDateFrom))
            ->when($visitDateTo !== '', fn($q) => $q->whereDate('visit_date', '<=', $visitDateTo))
            ->latest('visit_date')
            ->latest('id');

        $paginator = $query->paginate($perPage);

        // Summary counts for filter cards
        $summary = [
            'total' => (clone $query)->count(),
            'planned' => (clone $query)->where('encounter_status', 'planned')->count(),
            'arrived' => (clone $query)->where('encounter_status', 'arrived')->count(),
            'in-progress' => (clone $query)->where('encounter_status', 'in-progress')->count(),
            'finished' => (clone $query)->where('encounter_status', 'finished')->count(),
        ];

        return response()->json([
            'data' => array_map(fn(PatientVisit $visit): array => $this->mapVisit($visit), $paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'summary' => $summary,
        ]);
    }

    /**
     * Peta PatientVisit ke struktur untuk daftar pelayanan (sama dengan riwayat pendaftaran).
     */
    private function mapVisit(PatientVisit $visit): array
    {
        return [
            'id' => $visit->id,
            'visit_number' => $visit->visit_number,
            'visit_date' => $visit->visit_date?->toDateString(),
            'registration_time' => $visit->registration_time,
            'visit_type' => $visit->visit_type,
            'visit_method' => $visit->visit_method,
            'registration_status' => $visit->registration_status,
            'encounter_status' => $visit->encounter_status,
            'medical_record_number' => $visit->patient?->medical_record_number,
            'patient_full_name' => $visit->patient_name ?: $visit->patient?->name,
            'patient_name' => $visit->patient_name ?: $visit->patient?->name,
            'patient_nik' => $visit->patient_nik,
            'patient_nik_masked' => $this->maskNik($visit->patient_nik),
            'patient_gender' => $visit->patient_gender,
            'age_label' => AgeCalculator::label([
                'years' => $visit->age_years,
                'months' => $visit->age_months,
                'days' => $visit->age_days,
            ]),
            'chief_complaint' => $visit->chief_complaint,
            'patient_phone' => $visit->patient_phone,
            'patient_address' => $visit->patient_address,
            'poli' => $visit->poli ? [
                'id' => $visit->poli->id,
                'kode_poli' => $visit->poli->kode_poli,
                'nama_poli' => $visit->poli->nama_poli,
            ] : null,
            'practitioner' => $visit->practitioner ? [
                'id' => $visit->practitioner->id,
                'name' => $visit->practitioner->namaLengkap(),
            ] : null,
            'payer' => $visit->payer ? [
                'id' => $visit->payer->id,
                'kode' => $visit->payer->kode,
                'nama_sistem_bayar' => $visit->payer->nama_sistem_bayar,
                'jenis' => $visit->payer->jenis,
            ] : null,
            'examination' => $visit->examination ? [
                'id' => $visit->examination->id,
                'examined_at' => $visit->examination->examined_at?->toIso8601String(),
            ] : null,
        ];
    }

    private function maskNik(?string $nik): ?string
    {
        if ($nik === null || $nik === '') {
            return null;
        }

        return str_repeat('•', max(strlen($nik) - 4, 0)) . substr($nik, -4);
    }

    public function summary(Request $request): JsonResponse
    {
        $visitDate = $request->string('visit_date')->toString();

        $base = PatientVisit::query()
            ->when($visitDate !== '', fn($q) => $q->whereDate('visit_date', $visitDate));

        return response()->json([
            'data' => [
                'total' => (clone $base)->count(),
                'arrived' => (clone $base)->whereIn('encounter_status', ['planned', 'arrived'])->count(),
                'in_progress' => (clone $base)->where('encounter_status', 'in-progress')->count(),
                'finished' => (clone $base)->where('encounter_status', 'finished')->count(),
            ],
        ]);
    }

    public function show(PatientVisit $visit): JsonResponse
    {
        $visit->load([
            'patient:id,medical_record_number,nik,name,gender,birth_place,birth_date,age_years,age_months,age_days,phone,email,address,rt,rw,province_id,regency_id,district_id,village_id,postal_code,marital_status,citizenship,ihs_number,occupation,education,responsible_person,responsible_person_relation,responsible_person_phone,deceased_boolean,deceased_date_time',
            'poli:id,kode_poli,nama_poli',
            'practitioner:id,kode_pegawai,nama,gelar_depan,gelar_belakang',
            'payer:id,kode,nama',
            'examination',
            'diagnoses.diagnosa:id,kode_icd,nama_diagnosa,kategori',
            'procedures.tindakan:id,kode_icd9,nama_tindakan,kategori',
            'procedures.tarif:id,kode_tarif,nama_tarif,harga',
            'prescriptions.obat:id,kode_kfa,nama_obat,satuan,harga',
        ]);

        return response()->json([
            'data' => [
                'id' => $visit->id,
                'visit_number' => $visit->visit_number,
                'visit_date' => $visit->visit_date?->toDateString(),
                'registration_time' => $visit->registration_time,
                'visit_type' => $visit->visit_type,
                'visit_method' => $visit->visit_method,
                'registration_status' => $visit->registration_status,
                'encounter_status' => $visit->encounter_status,
                'medical_record_number' => $visit->patient?->medical_record_number,
                'patient_full_name' => $visit->patient?->name,
                'patient_nik' => $visit->patient?->nik,
                'patient_nik_masked' => $this->maskNik($visit->patient?->nik),
                'patient_gender' => $visit->patient?->gender,
                'age_label' => $visit->patient ? AgeCalculator::label(AgeCalculator::between($visit->patient->birth_date, $visit->visit_date)) : null,
                'birth_place' => $visit->patient?->birth_place,
                'birth_date' => $visit->patient?->birth_date?->toDateString(),
                'patient_phone' => $visit->patient?->phone,
                'patient_email' => $visit->patient?->email,
                'patient_address' => $visit->patient?->address,
                'birth_place' => $visit->patient?->birth_place,
                'birth_date' => $visit->patient?->birth_date?->toDateString(),
                'marital_status' => $visit->patient?->marital_status,
                'citizenship' => $visit->patient?->citizenship,
                'ihs_number' => $visit->patient?->ihs_number,
                'occupation' => $visit->patient?->occupation,
                'education' => $visit->patient?->education,
                'responsible_person' => $visit->patient?->responsible_person,
                'responsible_person_relation' => $visit->patient?->responsible_person_relation,
                'responsible_person_phone' => $visit->patient?->responsible_person_phone,
                'deceased_boolean' => $visit->patient?->deceased_boolean ?? false,
                'deceased_date_time' => $visit->patient?->deceased_date_time?->toIso8601String(),
                'chief_complaint' => $visit->chief_complaint,
                'poli' => $visit->poli ? [
                    'id' => $visit->poli->id,
                    'kode_poli' => $visit->poli->kode_poli,
                    'nama_poli' => $visit->poli->nama_poli,
                ] : null,
                'practitioner' => $visit->practitioner ? [
                    'id' => $visit->practitioner->id,
                    'name' => $visit->practitioner->namaLengkap(),
                ] : null,
                'payer' => $visit->payer ? [
                    'id' => $visit->payer->id,
                    'kode' => $visit->payer->kode,
                    'nama_sistem_bayar' => $visit->payer->nama_sistem_bayar ?? $visit->payer->nama,
                    'jenis' => $visit->payer->jenis ?? null,
                ] : null,
                'examination' => $visit->examination ? [
                    'id' => $visit->examination->id,
                    'examined_at' => $visit->examination->examined_at?->toIso8601String(),
                    'vital_signs' => $visit->examination->vital_signs,
                    'subjective' => $visit->examination->subjective,
                    'objective' => $visit->examination->objective,
                    'kesadaran' => $visit->examination->kesadaran,
                    'lingkar_perut' => $visit->examination->lingkar_perut,
                    'allergies' => $visit->examination->allergies_json ? json_decode($visit->examination->allergies_json, true) : [],
                    'assessment' => $visit->examination->assessment,
                    'plan' => $visit->examination->plan,
                ] : null,
                'diagnoses' => $visit->diagnoses->map(fn($d) => [
                    'id' => $d->id,
                    'diagnosa_id' => $d->diagnosa_id,
                    'nama_diagnosa' => $d->diagnosa?->nama_diagnosa,
                    'kode_icd' => $d->diagnosa?->kode_icd,
                    'jenis' => $d->jenis,
                    'catatan' => $d->catatan,
                ])->values(),
                'procedures' => $visit->procedures->map(fn($p) => [
                    'id' => $p->id,
                    'tindakan_id' => $p->tindakan_id,
                    'nama_tindakan' => $p->tindakan?->nama_tindakan,
                    'kode_icd9' => $p->tindakan?->kode_icd9,
                    'jumlah' => $p->jumlah,
                    'harga' => $p->harga,
                    'catatan' => $p->catatan,
                ])->values(),
                'prescriptions' => $visit->prescriptions->map(fn($p) => [
                    'id' => $p->id,
                    'obat_id' => $p->obat_id,
                    'nama_obat' => $p->obat?->nama_obat,
                    'kode_kfa' => $p->obat?->kode_kfa,
                    'satuan' => $p->obat?->satuan,
                    'jumlah' => $p->jumlah,
                    'aturan_pakai' => $p->aturan_pakai,
                    'catatan' => $p->catatan,
                    'harga' => $p->harga,
                ])->values(),
            ],
        ]);
    }

    public function updateStatus(UpdateEncounterStatusRequest $request, PatientVisit $visit): JsonResponse
    {
        $newStatus = $request->validated('encounter_status');

        $updates = ['encounter_status' => $newStatus];
        if ($newStatus === 'in-progress' && ! $visit->encounter_start) {
            $updates['encounter_start'] = now();
        }
        if ($newStatus === 'finished' && ! $visit->encounter_end) {
            $updates['encounter_end'] = now();
        }

        $visit->update($updates);

        return response()->json([
            'message' => 'Status pelayanan berhasil diperbarui.',
            'data' => $visit->fresh(),
        ]);
    }

    public function saveExamination(SaveExaminationRequest $request, PatientVisit $visit): JsonResponse
    {
        $validated = $request->validated();

        $visit = DB::transaction(function () use ($validated, $visit, $request): PatientVisit {
            $visit->examination()->updateOrCreate(
                ['patient_visit_id' => $visit->id],
                [
                    'vital_signs' => $validated['vital_signs'] ?? null,
                    'subjective' => $validated['subjective'] ?? null,
                    'objective' => $validated['objective'] ?? null,
                    'kesadaran' => $validated['kesadaran'] ?? null,
                    'lingkar_perut' => $validated['lingkar_perut'] ?? null,
                    'allergies_json' => isset($validated['allergies']) ? json_encode($validated['allergies']) : null,
                    'assessment' => $validated['assessment'] ?? null,
                    'plan' => $validated['plan'] ?? null,
                    'examined_by' => $request->user()?->id,
                    'examined_at' => now(),
                ]
            );

            if (array_key_exists('diagnoses', $validated)) {
                $visit->diagnoses()->delete();
                foreach ($validated['diagnoses'] ?? [] as $diag) {
                    $visit->diagnoses()->create([
                        'diagnosa_id' => $diag['diagnosa_id'],
                        'jenis' => $diag['jenis'],
                        'catatan' => $diag['catatan'] ?? null,
                    ]);
                }
            }

            if (array_key_exists('procedures', $validated)) {
                $visit->procedures()->delete();
                foreach ($validated['procedures'] ?? [] as $proc) {
                    $harga = $proc['harga'] ?? null;
                    if ($harga === null && ! empty($proc['tarif_id'])) {
                        $harga = Tarif::query()->whereKey($proc['tarif_id'])->value('harga') ?? 0;
                    }
                    $visit->procedures()->create([
                        'tindakan_id' => $proc['tindakan_id'],
                        'tarif_id' => $proc['tarif_id'] ?? null,
                        'jumlah' => $proc['jumlah'],
                        'harga' => $harga ?? 0,
                        'catatan' => $proc['catatan'] ?? null,
                    ]);
                }
            }

            if (array_key_exists('prescriptions', $validated)) {
                $visit->prescriptions()->delete();
                foreach ($validated['prescriptions'] ?? [] as $rx) {
                    $harga = $rx['harga'] ?? Obat::query()->whereKey($rx['obat_id'])->value('harga') ?? 0;
                    $visit->prescriptions()->create([
                        'obat_id' => $rx['obat_id'],
                        'jumlah' => $rx['jumlah'],
                        'aturan_pakai' => $rx['aturan_pakai'],
                        'catatan' => $rx['catatan'] ?? null,
                        'harga' => $harga,
                    ]);
                }
            }

            $finish = (bool) ($validated['finish_encounter'] ?? false);
            $visitUpdates = [];
            if (! $visit->encounter_start) {
                $visitUpdates['encounter_start'] = now();
            }
            if ($finish) {
                $visitUpdates['encounter_status'] = 'finished';
                $visitUpdates['encounter_end'] = now();
            } elseif (in_array($visit->encounter_status, ['planned', 'arrived'], true)) {
                $visitUpdates['encounter_status'] = 'in-progress';
            }

            if ($visitUpdates !== []) {
                $visit->update($visitUpdates);
            }

            return $visit->fresh([
                'patient:id,medical_record_number,name,gender,birth_date',
                'poli:id,kode_poli,nama_poli',
                'practitioner:id,kode_pegawai,nama,gelar_depan,gelar_belakang',
                'examination',
                'diagnoses.diagnosa:id,kode_icd,nama_diagnosa,kategori',
                'procedures.tindakan:id,kode_icd9,nama_tindakan,kategori',
                'procedures.tarif:id,kode_tarif,nama_tarif,harga',
                'prescriptions.obat:id,kode_kfa,nama_obat,satuan,harga',
            ]);
        });

        return response()->json([
            'message' => 'Data pemeriksaan berhasil disimpan.',
            'data' => $visit,
        ]);
    }
}
