<?php

namespace App\Http\Controllers\Api\V1\Pelayanan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelayanan\SaveExaminationRequest;
use App\Http\Requests\Pelayanan\UpdateEncounterStatusRequest;
use App\Models\Master\Obat;
use App\Models\Master\Tarif;
use App\Models\Pendaftaran\PatientVisit;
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
                'payer:id,kode,nama',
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

        // Summary counts for filter cards
        $summary = [
            'total' => (clone $query)->count(),
            'planned' => (clone $query)->where('encounter_status', 'planned')->count(),
            'arrived' => (clone $query)->where('encounter_status', 'arrived')->count(),
            'in-progress' => (clone $query)->where('encounter_status', 'in-progress')->count(),
            'finished' => (clone $query)->where('encounter_status', 'finished')->count(),
        ];

        return response()->json([
            'data' => $paginator->items(),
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
        $visit->load([
            'patient:id,medical_record_number,name,gender,birth_date,phone,address',
            'poli:id,kode_poli,nama_poli',
            'practitioner:id,kode_pegawai,nama,gelar_depan,gelar_belakang',
            'payer:id,kode,nama',
            'examination',
            'diagnoses.diagnosa:id,kode_icd,nama_diagnosa,kategori',
            'procedures.tindakan:id,kode_icd9,nama_tindakan,kategori',
            'procedures.tarif:id,kode_tarif,nama_tarif,harga',
            'prescriptions.obat:id,kode_kfa,nama_obat,satuan,harga',
        ]);

        return response()->json(['data' => $visit]);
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
