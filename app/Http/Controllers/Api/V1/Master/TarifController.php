<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Tarif\StoreRequest;
use App\Http\Requests\Master\Tarif\UpdateRequest;
use App\Http\Resources\Api\V1\Master\TarifResource;
use App\Models\Master\Tarif;
use App\Services\Master\TarifService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TarifController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Tarif::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim((string) $request->input('search', ''));
        $jenis = trim((string) $request->input('jenis', ''));

        $items = Tarif::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(fn ($builder) => $builder
                    ->where('kode_tarif', 'like', $like)
                    ->orWhere('nama_tarif', 'like', $like));
            })
            ->when($jenis !== '', fn ($query) => $query->where('jenis', $jenis))
            ->when(
                $request->has('is_active') && $request->input('is_active') !== null && $request->input('is_active') !== '',
                fn ($query) => $query->where('is_active', $request->boolean('is_active'))
            )
            ->orderBy('kode_tarif')
            ->orderBy('id')
            ->paginate($perPage);

        return TarifResource::collection($items)->additional([
            'summary' => $this->summaryCounts(),
        ]);
    }

    public function summary(): JsonResponse
    {
        Gate::authorize('viewAny', Tarif::class);

        return response()->json($this->summaryCounts());
    }

    public function store(StoreRequest $request, TarifService $service): TarifResource
    {
        Gate::authorize('create', Tarif::class);

        $tarif = $service->create($request->validated());

        return new TarifResource($tarif);
    }

    public function show(Tarif $tarif): TarifResource
    {
        Gate::authorize('view', $tarif);

        return new TarifResource($tarif);
    }

    public function update(UpdateRequest $request, Tarif $tarif, TarifService $service): TarifResource
    {
        Gate::authorize('update', $tarif);

        $updated = $service->update($tarif, $request->validated());

        return new TarifResource($updated);
    }

    public function updateStatus(Request $request, Tarif $tarif, TarifService $service): TarifResource
    {
        Gate::authorize('updateStatus', $tarif);

        $isActive = ! $tarif->is_active;

        if ($request->has('is_active')) {
            $validated = $request->validate([
                'is_active' => ['required', 'boolean'],
            ]);
            $isActive = (bool) $validated['is_active'];
        }

        return new TarifResource($service->updateStatus($tarif, $isActive));
    }

    /** @return array{total: int, aktif: int, nonaktif: int} */
    private function summaryCounts(): array
    {
        return [
            'total' => Tarif::query()->count(),
            'aktif' => Tarif::query()->where('is_active', true)->count(),
            'nonaktif' => Tarif::query()->where('is_active', false)->count(),
        ];
    }
}
