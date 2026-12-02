<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SistemBayar\StoreRequest;
use App\Http\Requests\Master\SistemBayar\UpdateRequest;
use App\Http\Resources\Api\V1\Master\SistemBayarResource;
use App\Models\Master\SistemBayar;
use App\Services\Master\SistemBayarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class SistemBayarController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', SistemBayar::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim((string) $request->input('search', ''));
        $jenis = trim((string) $request->input('jenis', ''));

        $items = SistemBayar::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(fn ($builder) => $builder
                    ->where('kode_sistem_bayar', 'like', $like)
                    ->orWhere('nama_sistem_bayar', 'like', $like));
            })
            ->when($jenis !== '', fn ($query) => $query->where('jenis', $jenis))
            ->when(
                $request->has('is_active') && $request->input('is_active') !== null && $request->input('is_active') !== '',
                fn ($query) => $query->where('is_active', $request->boolean('is_active'))
            )
            ->orderBy('kode_sistem_bayar')
            ->orderBy('id')
            ->paginate($perPage);

        return SistemBayarResource::collection($items)->additional([
            'summary' => $this->summaryCounts(),
        ]);
    }

    public function summary(): JsonResponse
    {
        Gate::authorize('viewAny', SistemBayar::class);

        return response()->json($this->summaryCounts());
    }

    public function store(StoreRequest $request, SistemBayarService $service): SistemBayarResource
    {
        Gate::authorize('create', SistemBayar::class);

        $sistemBayar = $service->create($request->validated());

        return new SistemBayarResource($sistemBayar);
    }

    public function show(SistemBayar $sistemBayar): SistemBayarResource
    {
        Gate::authorize('view', $sistemBayar);

        return new SistemBayarResource($sistemBayar);
    }

    public function update(UpdateRequest $request, SistemBayar $sistemBayar, SistemBayarService $service): SistemBayarResource
    {
        Gate::authorize('update', $sistemBayar);

        $updated = $service->update($sistemBayar, $request->validated());

        return new SistemBayarResource($updated);
    }

    public function updateStatus(Request $request, SistemBayar $sistemBayar, SistemBayarService $service): SistemBayarResource
    {
        Gate::authorize('updateStatus', $sistemBayar);

        $isActive = ! $sistemBayar->is_active;

        if ($request->has('is_active')) {
            $validated = $request->validate([
                'is_active' => ['required', 'boolean'],
            ]);
            $isActive = (bool) $validated['is_active'];
        }

        return new SistemBayarResource($service->updateStatus($sistemBayar, $isActive));
    }

    /** @return array{total: int, aktif: int, nonaktif: int} */
    private function summaryCounts(): array
    {
        return [
            'total' => SistemBayar::query()->count(),
            'aktif' => SistemBayar::query()->where('is_active', true)->count(),
            'nonaktif' => SistemBayar::query()->where('is_active', false)->count(),
        ];
    }
}
