<?php

namespace App\Http\Controllers\Api\V1\Pelayanan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelayanan\SaveAsesmenVitalRequest;
use App\Http\Requests\Pelayanan\SaveDiagnosaTindakanRequest;
use App\Http\Requests\Pelayanan\SaveExaminationRequest;
use App\Http\Requests\Pelayanan\SaveOrderLabRequest;
use App\Http\Requests\Pelayanan\SaveResepRequest;
use App\Http\Requests\Pelayanan\SaveSoapFisikRequest;
use App\Http\Requests\Pelayanan\SaveTindakLanjutRequest;
use App\Http\Requests\Pelayanan\UpdateEncounterStatusRequest;
use App\Models\Master\Obat;
use App\Models\Master\Tarif;
use App\Models\Pelayanan\VisitLabOrder;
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
                'payer:id,kode_sistem_bayar,nama_sistem_bayar,jenis,kode_bpjs',
                'examination:id,patient_visit_id,examined_at',
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('visit_number', 'like', "%{$search}%")
                        ->orWhere('patient_name', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($q) => $q->where('encounter_status', $status))
            ->when($poliId > 0, fn ($q) => $q->where('poli_id', $poliId))
            ->when($visitDateFrom !== '', fn ($q) => $q->whereDate('visit_date', '>=', $visitDateFrom))
            ->when($visitDateTo !== '', fn ($q) => $q->whereDate('visit_date', '<=', $visitDateTo))
            ->latest('visit_date')
            ->latest('id');

        $paginator = $query->paginate($perPage);

        $summary = [
            'total' => (clone $query)->count(),
            'planned' => (clone $query)->where('encounter_status', 'planned')->count(),
            'arrived' => (clone $query)->where('encounter_status', 'arrived')->count(),
            'in-progress' => (clone $query)->where('encounter_status', 'in-progress')->count(),
            'finished' => (clone $query)->where('encounter_status', 'finished')->count(),
        ];

        return response()->json([
            'data' => array_map(fn (PatientVisit $visit): array => $this->mapVisit($visit), $paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'summary' => $summary,
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $visitDate = $request->string('visit_date')->toString();

        $base = PatientVisit::query()
            ->when($visitDate !== '', fn ($q) => $q->whereDate('visit_date', $visitDate));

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
        return response()->json([
            'data' => $this->formatVisitDetail($visit),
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
            'data' => $this->formatVisitDetail($visit),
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

            return $visit;
        });

        return response()->json([
            'message' => 'Pemeriksaan berhasil disimpan.',
            'data' => $this->formatVisitDetail($visit),
        ]);
    }

    public function saveAsesmenVital(SaveAsesmenVitalRequest $request, PatientVisit $visit): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $visit, $request): void {
            if (array_key_exists('chief_complaint', $validated)) {
                $visit->chief_complaint = $validated['chief_complaint'];
                $visit->save();
            }

            $visit->examination()->updateOrCreate(
                ['patient_visit_id' => $visit->id],
                [
                    'riwayat_penyakit_sekarang' => $validated['riwayat_penyakit_sekarang'] ?? null,
                    'riwayat_penyakit_dahulu' => $validated['riwayat_penyakit_dahulu'] ?? null,
                    'riwayat_penyakit_keluarga' => $validated['riwayat_penyakit_keluarga'] ?? null,
                    'riwayat_pengobatan' => $validated['riwayat_pengobatan'] ?? null,
                    'lama_sakit_hari' => $validated['lama_sakit_hari'] ?? null,
                    'allergies_json' => array_key_exists('allergies', $validated)
                        ? json_encode($validated['allergies'] ?? [])
                        : null,
                    'vital_signs' => $validated['vital_signs'] ?? null,
                    'kesadaran' => $validated['kesadaran'] ?? null,
                    'kd_sadar_bpjs' => $validated['kd_sadar_bpjs'] ?? null,
                    'lingkar_perut' => $validated['lingkar_perut'] ?? null,
                    'imt' => $validated['imt'] ?? null,
                    'examined_by' => $request->user()?->id,
                    'examined_at' => now(),
                ]
            );

            $this->markVisitInProgress($visit);
        });

        return response()->json([
            'message' => 'Asesmen awal & tanda vital berhasil disimpan.',
            'data' => $this->formatVisitDetail($visit),
        ]);
    }

    public function saveSoap(SaveSoapFisikRequest $request, PatientVisit $visit): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $visit, $request): void {
            $visit->examination()->updateOrCreate(
                ['patient_visit_id' => $visit->id],
                [
                    'subjective' => $validated['subjective'] ?? null,
                    'objective' => $validated['objective'] ?? null,
                    'assessment' => $validated['assessment'] ?? null,
                    'plan' => $validated['plan'] ?? null,
                    'prognosa' => $validated['prognosa'] ?? null,
                    'pemeriksaan_fisik_json' => array_key_exists('pemeriksaan_fisik', $validated)
                        ? json_encode($validated['pemeriksaan_fisik'] ?? [])
                        : null,
                    'examined_by' => $request->user()?->id,
                    'examined_at' => now(),
                ]
            );

            $this->markVisitInProgress($visit);
        });

        return response()->json([
            'message' => 'SOAP & pemeriksaan fisik berhasil disimpan.',
            'data' => $this->formatVisitDetail($visit),
        ]);
    }

    public function saveDiagnosaTindakan(SaveDiagnosaTindakanRequest $request, PatientVisit $visit): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $visit): void {
            if (array_key_exists('diagnoses', $validated)) {
                $visit->diagnoses()->delete();
                foreach ($validated['diagnoses'] ?? [] as $diag) {
                    $visit->diagnoses()->create([
                        'diagnosa_id' => $diag['diagnosa_id'],
                        'jenis' => $diag['jenis'],
                        'status_kasus' => $diag['status_kasus'] ?? 'baru',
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

            $this->markVisitInProgress($visit);
        });

        return response()->json([
            'message' => 'Diagnosa & tindakan berhasil disimpan.',
            'data' => $this->formatVisitDetail($visit),
        ]);
    }

    public function saveResep(SaveResepRequest $request, PatientVisit $visit): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $visit): void {
            if (array_key_exists('prescriptions', $validated)) {
                $visit->prescriptions()->delete();
                foreach ($validated['prescriptions'] ?? [] as $rx) {
                    $harga = $rx['harga'] ?? Obat::query()->whereKey($rx['obat_id'])->value('harga') ?? 0;
                    $visit->prescriptions()->create([
                        'obat_id' => $rx['obat_id'],
                        'jenis_resep' => $rx['jenis_resep'] ?? 'non_racikan',
                        'dosis' => $rx['dosis'] ?? null,
                        'frekuensi' => $rx['frekuensi'] ?? null,
                        'durasi_hari' => $rx['durasi_hari'] ?? null,
                        'rute_pemberian' => $rx['rute_pemberian'] ?? null,
                        'jumlah' => $rx['jumlah'],
                        'aturan_pakai' => $rx['aturan_pakai'],
                        'catatan' => $rx['catatan'] ?? null,
                        'harga' => $harga,
                    ]);
                }
            }

            $this->markVisitInProgress($visit);
        });

        return response()->json([
            'message' => 'E-Resep berhasil disimpan.',
            'data' => $this->formatVisitDetail($visit),
        ]);
    }

    public function saveOrderLab(SaveOrderLabRequest $request, PatientVisit $visit): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $visit, $request): void {
            $status = $validated['status'] ?? 'ordered';
            $payload = [
                'jenis' => $validated['jenis'],
                'nama_pemeriksaan' => $validated['nama_pemeriksaan'],
                'kode_loinc' => $validated['kode_loinc'] ?? null,
                'prioritas' => $validated['prioritas'] ?? 'routine',
                'catatan_klinis' => $validated['catatan_klinis'] ?? null,
                'status' => $status,
                'hasil' => $validated['hasil'] ?? null,
                'nilai_rujukan' => $validated['nilai_rujukan'] ?? null,
                'satuan_hasil' => $validated['satuan_hasil'] ?? null,
            ];

            if (! empty($validated['id'])) {
                $order = VisitLabOrder::query()
                    ->where('patient_visit_id', $visit->id)
                    ->whereKey($validated['id'])
                    ->firstOrFail();

                if ($status === 'completed' && ! $order->resulted_at) {
                    $payload['resulted_at'] = now();
                }

                $order->update($payload);
            } else {
                $payload['ordered_by'] = $request->user()?->id;
                $payload['ordered_at'] = now();
                if ($status === 'completed') {
                    $payload['resulted_at'] = now();
                }

                $visit->labOrders()->create($payload);
            }

            $this->markVisitInProgress($visit);
        });

        return response()->json([
            'message' => 'Order penunjang berhasil disimpan.',
            'data' => $this->formatVisitDetail($visit),
        ]);
    }

    public function deleteOrderLab(PatientVisit $visit, VisitLabOrder $order): JsonResponse
    {
        abort_if($order->patient_visit_id !== $visit->id, 404);

        $order->delete();

        return response()->json([
            'message' => 'Order penunjang berhasil dihapus.',
            'data' => $this->formatVisitDetail($visit),
        ]);
    }

    public function saveTindakLanjut(SaveTindakLanjutRequest $request, PatientVisit $visit): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $visit, $request): void {
            if (array_key_exists('edukasi', $validated)) {
                $visit->examination()->updateOrCreate(
                    ['patient_visit_id' => $visit->id],
                    [
                        'edukasi' => $validated['edukasi'],
                        'examined_by' => $request->user()?->id,
                        'examined_at' => now(),
                    ]
                );
            }

            $visit->update([
                'status_pulang' => $validated['status_pulang'] ?? $visit->status_pulang,
                'kd_status_pulang_bpjs' => $validated['kd_status_pulang_bpjs'] ?? $visit->kd_status_pulang_bpjs,
                'tgl_kontrol_ulang' => $validated['tgl_kontrol_ulang'] ?? $visit->tgl_kontrol_ulang,
                'faskes_rujukan' => $validated['faskes_rujukan'] ?? $visit->faskes_rujukan,
                'poli_rujukan' => $validated['poli_rujukan'] ?? $visit->poli_rujukan,
                'catatan_tindak_lanjut' => $validated['catatan_tindak_lanjut'] ?? $visit->catatan_tindak_lanjut,
                'no_sep' => $validated['no_sep'] ?? $visit->no_sep,
                'no_kunjungan_pcare' => $validated['no_kunjungan_pcare'] ?? $visit->no_kunjungan_pcare,
            ]);

            $this->markVisitInProgress($visit);
        });

        return response()->json([
            'message' => 'Edukasi & tindak lanjut berhasil disimpan.',
            'data' => $this->formatVisitDetail($visit),
        ]);
    }

    private function markVisitInProgress(PatientVisit $visit): void
    {
        $visitUpdates = [];
        if (! $visit->encounter_start) {
            $visitUpdates['encounter_start'] = now();
        }
        if (in_array($visit->encounter_status, ['planned', 'arrived'], true)) {
            $visitUpdates['encounter_status'] = 'in-progress';
        }
        if ($visitUpdates !== []) {
            $visit->update($visitUpdates);
        }
    }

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
                'kode' => $visit->payer->kode_sistem_bayar,
                'kode_sistem_bayar' => $visit->payer->kode_sistem_bayar,
                'nama_sistem_bayar' => $visit->payer->nama_sistem_bayar,
                'jenis' => $visit->payer->jenis,
                'kode_bpjs' => $visit->payer->kode_bpjs,
            ] : null,
            'examination' => $visit->examination ? [
                'id' => $visit->examination->id,
                'examined_at' => $visit->examination->examined_at?->toIso8601String(),
            ] : null,
        ];
    }

    private function formatVisitDetail(PatientVisit $visit): array
    {
        $visit = $visit->fresh([
            'patient:id,medical_record_number,nik,name,gender,birth_place,birth_date,age_years,age_months,age_days,phone,email,address,rt,rw,province_id,regency_id,district_id,village_id,postal_code,marital_status,citizenship,ihs_number,occupation,education,responsible_person,responsible_person_relation,responsible_person_phone,deceased_boolean,deceased_date_time',
            'poli:id,kode_poli,nama_poli,kode_bpjs,kode_satu_sehat',
            'practitioner:id,kode_pegawai,nama,gelar_depan,gelar_belakang,ihs_number,sip',
            'payer:id,kode_sistem_bayar,nama_sistem_bayar,jenis,kode_bpjs',
            'examination',
            'diagnoses.diagnosa:id,kode,nama_id,nama_en,kategori',
            'procedures.tindakan:id,kode,nama_id,nama_en,kategori',
            'procedures.tarif:id,kode_tarif,nama_tarif,harga',
            'prescriptions.obat:id,kode_kfa,nama_obat,satuan,harga',
            'labOrders',
        ]);

        return [
            'id' => $visit->id,
            'visit_number' => $visit->visit_number,
            'visit_date' => $visit->visit_date?->toDateString(),
            'registration_time' => $visit->registration_time,
            'visit_type' => $visit->visit_type,
            'visit_method' => $visit->visit_method,
            'registration_status' => $visit->registration_status,
            'encounter_status' => $visit->encounter_status,
            'encounter_start' => $visit->encounter_start?->toIso8601String(),
            'encounter_end' => $visit->encounter_end?->toIso8601String(),
            'satusehat_encounter_id' => $visit->satusehat_encounter_id,
            'insurance_type' => $visit->insurance_type,
            'insurance_number' => $visit->insurance_number,
            'referral_number' => $visit->referral_number,
            'no_sep' => $visit->no_sep,
            'no_kunjungan_pcare' => $visit->no_kunjungan_pcare,
            'status_pulang' => $visit->status_pulang,
            'kd_status_pulang_bpjs' => $visit->kd_status_pulang_bpjs,
            'tgl_kontrol_ulang' => $visit->tgl_kontrol_ulang?->toDateString(),
            'faskes_rujukan' => $visit->faskes_rujukan,
            'poli_rujukan' => $visit->poli_rujukan,
            'catatan_tindak_lanjut' => $visit->catatan_tindak_lanjut,
            'medical_record_number' => $visit->patient?->medical_record_number,
            'patient_full_name' => $visit->patient_name ?: $visit->patient?->name,
            'patient_name' => $visit->patient_name ?: $visit->patient?->name,
            'patient_nik' => $visit->patient_nik ?: $visit->patient?->nik,
            'patient_nik_masked' => $this->maskNik($visit->patient_nik ?: $visit->patient?->nik),
            'patient_gender' => $visit->patient_gender ?: $visit->patient?->gender,
            'age_label' => AgeCalculator::label([
                'years' => $visit->age_years,
                'months' => $visit->age_months,
                'days' => $visit->age_days,
            ]),
            'birth_place' => $visit->patient_birth_place ?: $visit->patient?->birth_place,
            'birth_date' => ($visit->patient_birth_date ?: $visit->patient?->birth_date)?->toDateString(),
            'patient_phone' => $visit->patient_phone ?: $visit->patient?->phone,
            'patient_email' => $visit->patient_email ?: $visit->patient?->email,
            'patient_address' => $visit->patient_address ?: $visit->patient?->address,
            'marital_status' => $visit->patient_marital_status ?: $visit->patient?->marital_status,
            'citizenship' => $visit->patient_citizenship ?: $visit->patient?->citizenship,
            'ihs_number' => $visit->patient?->ihs_number,
            'occupation' => $visit->patient_occupation ?: $visit->patient?->occupation,
            'education' => $visit->patient_education ?: $visit->patient?->education,
            'responsible_person' => $visit->patient_responsible_person ?: $visit->patient?->responsible_person,
            'responsible_person_relation' => $visit->patient_responsible_person_relation ?: $visit->patient?->responsible_person_relation,
            'responsible_person_phone' => $visit->patient_responsible_person_phone ?: $visit->patient?->responsible_person_phone,
            'deceased_boolean' => $visit->patient?->deceased_boolean ?? false,
            'deceased_date_time' => $visit->patient?->deceased_date_time?->toIso8601String(),
            'chief_complaint' => $visit->chief_complaint,
            'poli' => $visit->poli ? [
                'id' => $visit->poli->id,
                'kode_poli' => $visit->poli->kode_poli,
                'nama_poli' => $visit->poli->nama_poli,
                'kode_bpjs' => $visit->poli->kode_bpjs,
                'kode_satu_sehat' => $visit->poli->kode_satu_sehat,
            ] : null,
            'practitioner' => $visit->practitioner ? [
                'id' => $visit->practitioner->id,
                'name' => $visit->practitioner->namaLengkap(),
                'ihs_number' => $visit->practitioner->ihs_number,
                'sip' => $visit->practitioner->sip,
            ] : null,
            'payer' => $visit->payer ? [
                'id' => $visit->payer->id,
                'kode' => $visit->payer->kode_sistem_bayar,
                'kode_sistem_bayar' => $visit->payer->kode_sistem_bayar,
                'nama_sistem_bayar' => $visit->payer->nama_sistem_bayar,
                'jenis' => $visit->payer->jenis,
                'kode_bpjs' => $visit->payer->kode_bpjs,
            ] : null,
            'examination' => $visit->examination ? [
                'id' => $visit->examination->id,
                'examined_at' => $visit->examination->examined_at?->toIso8601String(),
                'vital_signs' => $visit->examination->vital_signs,
                'subjective' => $visit->examination->subjective,
                'riwayat_penyakit_sekarang' => $visit->examination->riwayat_penyakit_sekarang,
                'riwayat_penyakit_dahulu' => $visit->examination->riwayat_penyakit_dahulu,
                'riwayat_penyakit_keluarga' => $visit->examination->riwayat_penyakit_keluarga,
                'riwayat_pengobatan' => $visit->examination->riwayat_pengobatan,
                'lama_sakit_hari' => $visit->examination->lama_sakit_hari,
                'allergies' => $visit->examination->allergies_json ? json_decode($visit->examination->allergies_json, true) : [],
                'objective' => $visit->examination->objective,
                'kesadaran' => $visit->examination->kesadaran,
                'kd_sadar_bpjs' => $visit->examination->kd_sadar_bpjs,
                'lingkar_perut' => $visit->examination->lingkar_perut,
                'imt' => $visit->examination->imt,
                'pemeriksaan_fisik' => $visit->examination->pemeriksaan_fisik_json ? json_decode($visit->examination->pemeriksaan_fisik_json, true) : [],
                'assessment' => $visit->examination->assessment,
                'prognosa' => $visit->examination->prognosa,
                'plan' => $visit->examination->plan,
                'edukasi' => $visit->examination->edukasi,
            ] : null,
            'diagnoses' => $visit->diagnoses->map(fn ($d) => [
                'id' => $d->id,
                'diagnosa_id' => $d->diagnosa_id,
                'kode_icd' => $d->diagnosa?->kode,
                'kode' => $d->diagnosa?->kode,
                'nama_diagnosa' => $d->diagnosa?->nama_id,
                'nama_id' => $d->diagnosa?->nama_id,
                'jenis' => $d->jenis,
                'status_kasus' => $d->status_kasus,
                'catatan' => $d->catatan,
                'satusehat_condition_id' => $d->satusehat_condition_id,
            ])->values(),
            'procedures' => $visit->procedures->map(fn ($p) => [
                'id' => $p->id,
                'tindakan_id' => $p->tindakan_id,
                'tarif_id' => $p->tarif_id,
                'kode_icd9' => $p->tindakan?->kode,
                'kode' => $p->tindakan?->kode,
                'nama_tindakan' => $p->tindakan?->nama_id,
                'nama_id' => $p->tindakan?->nama_id,
                'jumlah' => $p->jumlah,
                'harga' => $p->harga,
                'catatan' => $p->catatan,
                'satusehat_procedure_id' => $p->satusehat_procedure_id,
            ])->values(),
            'prescriptions' => $visit->prescriptions->map(fn ($p) => [
                'id' => $p->id,
                'obat_id' => $p->obat_id,
                'jenis_resep' => $p->jenis_resep,
                'dosis' => $p->dosis,
                'frekuensi' => $p->frekuensi,
                'durasi_hari' => $p->durasi_hari,
                'rute_pemberian' => $p->rute_pemberian,
                'nama_obat' => $p->obat?->nama_obat,
                'kode_kfa' => $p->obat?->kode_kfa,
                'satuan' => $p->obat?->satuan,
                'jumlah' => $p->jumlah,
                'aturan_pakai' => $p->aturan_pakai,
                'catatan' => $p->catatan,
                'harga' => $p->harga,
                'satusehat_medreq_id' => $p->satusehat_medreq_id,
            ])->values(),
            'lab_orders' => $visit->labOrders->map(fn (VisitLabOrder $o) => [
                'id' => $o->id,
                'jenis' => $o->jenis,
                'nama_pemeriksaan' => $o->nama_pemeriksaan,
                'kode_loinc' => $o->kode_loinc,
                'prioritas' => $o->prioritas,
                'catatan_klinis' => $o->catatan_klinis,
                'status' => $o->status,
                'hasil' => $o->hasil,
                'nilai_rujukan' => $o->nilai_rujukan,
                'satuan_hasil' => $o->satuan_hasil,
                'satusehat_service_request_id' => $o->satusehat_service_request_id,
                'satusehat_diagnostic_report_id' => $o->satusehat_diagnostic_report_id,
                'ordered_at' => $o->ordered_at?->toIso8601String(),
                'resulted_at' => $o->resulted_at?->toIso8601String(),
            ])->values(),
        ];
    }

    private function maskNik(?string $nik): ?string
    {
        if ($nik === null || $nik === '') {
            return null;
        }

        return str_repeat('•', max(strlen($nik) - 4, 0)).substr($nik, -4);
    }
}
