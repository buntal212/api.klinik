<?php

namespace App\Http\Controllers\Api\V1\Pendaftaran;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran\Patient;
use App\Models\Pendaftaran\PatientVisit;
use App\Support\AgeCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RiwayatPendaftaranController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Patient::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'visit_date_from' => ['nullable', 'date'],
            'visit_date_to' => ['nullable', 'date'],
            'poli_id' => ['nullable', 'integer'],
            'practitioner_id' => ['nullable', 'integer'],
            'sistem_bayar_id' => ['nullable', 'integer'],
            'visit_type' => ['nullable', Rule::in(['new', 'follow_up', 'other'])],
            'registration_status' => ['nullable', 'string', 'max:30'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $perPage = (int) ($validated['per_page'] ?? 15);

        $paginator = PatientVisit::query()
            ->with([
                'patient:id,medical_record_number',
                'poli:id,kode_poli,nama_poli',
                'practitioner:id,kode_pegawai,nama,gelar_depan,gelar_belakang',
                'payer:id,nama_sistem_bayar,jenis',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('visit_number', 'like', '%'.$search.'%')
                        ->orWhere('patient_name', 'like', '%'.$search.'%')
                        ->orWhereHas('patient', fn (Builder $p) => $p->where('medical_record_number', 'like', '%'.$search.'%'));
                });
            })
            ->when(! empty($validated['visit_date_from']), fn (Builder $query) => $query->whereDate('visit_date', '>=', $validated['visit_date_from']))
            ->when(! empty($validated['visit_date_to']), fn (Builder $query) => $query->whereDate('visit_date', '<=', $validated['visit_date_to']))
            ->when(! empty($validated['poli_id']), fn (Builder $query) => $query->where('poli_id', $validated['poli_id']))
            ->when(! empty($validated['practitioner_id']), fn (Builder $query) => $query->where('practitioner_id', $validated['practitioner_id']))
            ->when(! empty($validated['sistem_bayar_id']), fn (Builder $query) => $query->where('sistem_bayar_id', $validated['sistem_bayar_id']))
            ->when(! empty($validated['visit_type']), fn (Builder $query) => $query->where('visit_type', $validated['visit_type']))
            ->when(! empty($validated['registration_status']), fn (Builder $query) => $query->where('registration_status', $validated['registration_status']))
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->paginate($perPage);

        $data = collect($paginator->items())->map(fn (PatientVisit $visit) => $this->visitSummary($visit))->values();

        $today = now()->toDateString();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'summary' => [
                'total' => PatientVisit::query()->count(),
                'hari_ini' => PatientVisit::query()->whereDate('visit_date', $today)->count(),
                'kunjungan_baru' => PatientVisit::query()->where('visit_type', 'new')->count(),
            ],
        ]);
    }

    public function show(PatientVisit $visit): JsonResponse
    {
        Gate::authorize('viewAny', Patient::class);

        $visit->load([
            'patient:id,medical_record_number',
            'poli:id,kode_poli,nama_poli',
            'practitioner:id,kode_pegawai,nama,gelar_depan,gelar_belakang',
            'payer:id,nama_sistem_bayar,jenis',
        ]);

        $payload = $this->visitSummary($visit);
        $payload['snapshot'] = [
            'patient_nik_masked' => $this->maskNik($visit->patient_nik),
            'patient_gender' => $visit->patient_gender,
            'patient_birth_place' => $visit->patient_birth_place,
            'patient_birth_date' => $visit->patient_birth_date?->toDateString(),
            'patient_phone' => $visit->patient_phone,
            'patient_email' => $visit->patient_email,
            'patient_religion' => $visit->patient_religion,
            'patient_occupation' => $visit->patient_occupation,
            'patient_education' => $visit->patient_education,
            'patient_marital_status' => $visit->patient_marital_status,
            'patient_address' => $visit->patient_address,
            'patient_rt' => $visit->patient_rt,
            'patient_rw' => $visit->patient_rw,
            'patient_postal_code' => $visit->patient_postal_code,
            'patient_responsible_person' => $visit->patient_responsible_person,
            'patient_responsible_person_relation' => $visit->patient_responsible_person_relation,
            'patient_responsible_person_phone' => $visit->patient_responsible_person_phone,
            'insurance_number' => $visit->insurance_number,
            'referral_number' => $visit->referral_number,
            'chief_complaint' => $visit->chief_complaint,
        ];

        return response()->json(['data' => $payload]);
    }

    /**
     * @return array<string, mixed>
     */
    private function visitSummary(PatientVisit $visit): array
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
            'patient_id' => $visit->patient_id,
            'medical_record_number' => $visit->patient?->medical_record_number,
            'patient_name' => $visit->patient_name,
            'patient_gender' => $visit->patient_gender,
            'age_label' => AgeCalculator::label([
                'years' => $visit->age_years,
                'months' => $visit->age_months,
                'days' => $visit->age_days,
            ]),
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
                'nama_sistem_bayar' => $visit->payer->nama_sistem_bayar,
                'jenis' => $visit->payer->jenis,
            ] : null,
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
