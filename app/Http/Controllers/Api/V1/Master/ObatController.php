<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Obat\StoreRequest;
use App\Http\Requests\Master\Obat\UpdateRequest;
use App\Http\Resources\Api\V1\Master\ObatResource;
use App\Models\Master\Obat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ObatController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Obat::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim((string) $request->input('search', ''));
        $jenis = trim((string) $request->input('jenis', ''));

        $items = Obat::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(fn ($builder) => $builder
                    ->where('kode_kfa', 'like', $like)
                    ->orWhere('nama_obat', 'like', $like));
            })
            ->when($jenis !== '', fn ($query) => $query->where('jenis', $jenis))
            ->when(
                $request->has('is_active') && $request->input('is_active') !== null && $request->input('is_active') !== '',
                fn ($query) => $query->where('is_active', $request->boolean('is_active'))
            )
            ->orderBy('kode_kfa')
            ->orderBy('id')
            ->paginate($perPage);

        return ObatResource::collection($items)->additional([
            'summary' => $this->summaryCounts(),
        ]);
    }

    public function summary(): JsonResponse
    {
        Gate::authorize('viewAny', Obat::class);

        return response()->json($this->summaryCounts());
    }

    public function store(StoreRequest $request): ObatResource
    {
        Gate::authorize('create', Obat::class);

        $obat = Obat::query()->create($request->validated());

        return new ObatResource($obat);
    }

    public function show(Obat $obat): ObatResource
    {
        Gate::authorize('view', $obat);

        return new ObatResource($obat);
    }

    public function update(UpdateRequest $request, Obat $obat): ObatResource
    {
        Gate::authorize('update', $obat);

        $obat->update($request->validated());

        return new ObatResource($obat);
    }

    public function updateStatus(Request $request, Obat $obat): ObatResource
    {
        Gate::authorize('updateStatus', $obat);

        $isActive = ! $obat->is_active;

        if ($request->has('is_active')) {
            $validated = $request->validate([
                'is_active' => ['required', 'boolean'],
            ]);
            $isActive = (bool) $validated['is_active'];
        }

        $obat->update(['is_active' => $isActive]);

        return new ObatResource($obat);
    }

    /** @return array{total: int, aktif: int, nonaktif: int} */
    private function summaryCounts(): array
    {
        return [
            'total' => Obat::query()->count(),
            'aktif' => Obat::query()->where('is_active', true)->count(),
            'nonaktif' => Obat::query()->where('is_active', false)->count(),
        ];
    }
}
