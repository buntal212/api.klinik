<?php

namespace App\Http\Controllers\Api\V1\Pendaftaran;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran\Patient;
use App\Support\AgeCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MasterPasienController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Patient::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other', 'unknown'])],
            'active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $gender = $validated['gender'] ?? null;
        $hasActiveFilter = array_key_exists('active', $validated) && $validated['active'] !== null;
        $perPage = (int) ($validated['per_page'] ?? 15);

        $paginator = Patient::query()
            ->withCount('visits')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('medical_record_number', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%');

                    if (preg_match('/^\d{16}$/', $search)) {
                        $nested->orWhere('nik', $search);
                    }
                });
            })
            ->when($gender !== null, fn (Builder $query) => $query->where('gender', $gender))
            ->when($hasActiveFilter, fn (Builder $query) => $query->where('active', (bool) $validated['active']))
            ->orderByDesc('id')
            ->paginate($perPage);

        $data = collect($paginator->items())->map(function (Patient $patient): array {
            $age = AgeCalculator::current($patient->birth_date);

            return [
                'id' => $patient->id,
                'medical_record_number' => $patient->medical_record_number,
                'name' => $patient->name,
                'gender' => $patient->gender,
                'birth_place' => $patient->birth_place,
                'birth_date' => $patient->birth_date?->toDateString(),
                'current_age' => AgeCalculator::label($age),
                'nik_masked' => $this->maskNik($patient->nik),
                'phone' => $patient->phone,
                'active' => (bool) $patient->active,
                'visits_count' => (int) ($patient->visits_count ?? 0),
                'created_at' => $patient->created_at?->toISOString(),
            ];
        })->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'summary' => [
                'total' => Patient::query()->count(),
                'aktif' => Patient::query()->where('active', true)->count(),
                'nonaktif' => Patient::query()->where('active', false)->count(),
            ],
        ]);
    }

    private function maskNik(?string $nik): ?string
    {
        if ($nik === null || $nik === '') {
            return null;
        }

        return str_repeat('•', max(strlen($nik) - 4, 0)).substr($nik, -4);
    }
}
