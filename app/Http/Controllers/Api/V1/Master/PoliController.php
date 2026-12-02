<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Poli\StoreRequest;
use App\Http\Requests\Master\Poli\UpdateRequest;
use App\Http\Resources\Api\V1\Master\PoliResource;
use App\Models\Master\Poli;
use App\Services\Master\PoliService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PoliController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Poli::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim((string) $request->input('search', ''));

        $polis = Poli::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(fn ($builder) => $builder
                    ->where('nama_poli', 'like', $like)
                    ->orWhere('kode_poli', 'like', $like)
                    ->orWhere('kode_bpjs', 'like', $like));
            })
            ->when(
                $request->has('is_active') && $request->input('is_active') !== null && $request->input('is_active') !== '',
                fn ($query) => $query->where('is_active', $request->boolean('is_active'))
            )
            ->orderBy('kode_poli')
            ->orderBy('id')
            ->paginate($perPage);

        return PoliResource::collection($polis)->additional([
            'summary' => $this->summaryCounts(),
        ]);
    }

    public function summary(): JsonResponse
    {
        Gate::authorize('viewAny', Poli::class);

        return response()->json($this->summaryCounts());
    }

    public function store(StoreRequest $request, PoliService $service): PoliResource
    {
        Gate::authorize('create', Poli::class);

        $poli = $service->create($request->validated());

        return new PoliResource($poli);
    }

    public function show(Poli $poli): PoliResource
    {
        Gate::authorize('view', $poli);

        return new PoliResource($poli);
    }

    public function update(UpdateRequest $request, Poli $poli, PoliService $service): PoliResource
    {
        Gate::authorize('update', $poli);

        $updated = $service->update($poli, $request->validated());

        return new PoliResource($updated);
    }

    public function updateStatus(Request $request, Poli $poli, PoliService $service): PoliResource
    {
        Gate::authorize('updateStatus', $poli);

        $isActive = ! $poli->is_active;

        if ($request->has('is_active')) {
            $validated = $request->validate([
                'is_active' => ['required', 'boolean'],
            ]);
            $isActive = (bool) $validated['is_active'];
        }

        return new PoliResource($service->updateStatus($poli, $isActive));
    }

    /** @return array{total: int, aktif: int, nonaktif: int} */
    private function summaryCounts(): array
    {
        return [
            'total' => Poli::query()->count(),
            'aktif' => Poli::query()->where('is_active', true)->count(),
            'nonaktif' => Poli::query()->where('is_active', false)->count(),
        ];
    }
}
