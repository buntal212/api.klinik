<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Tindakan\StoreRequest;
use App\Http\Requests\Master\Tindakan\UpdateRequest;
use App\Http\Resources\Api\V1\Master\TindakanResource;
use App\Models\Master\Tindakan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TindakanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Tindakan::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim((string) $request->input('search', ''));
        $kategori = trim((string) $request->input('kategori', ''));

        $items = Tindakan::query()
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(fn ($builder) => $builder
                    ->where('kode', 'like', $like)
                    ->orWhere('nama_id', 'like', $like)
                    ->orWhere('nama_en', 'like', $like));
            })
            ->when($kategori !== '', fn ($query) => $query->where('kategori', $kategori))
            ->when(
                $request->has('is_active') && $request->input('is_active') !== null && $request->input('is_active') !== '',
                fn ($query) => $query->where('is_active', $request->boolean('is_active'))
            )
            ->orderBy('kode')
            ->orderBy('id')
            ->paginate($perPage);

        return TindakanResource::collection($items)->additional([
            'summary' => $this->summaryCounts(),
        ]);
    }

    public function summary(): JsonResponse
    {
        Gate::authorize('viewAny', Tindakan::class);

        return response()->json($this->summaryCounts());
    }

    public function store(StoreRequest $request): TindakanResource
    {
        Gate::authorize('create', Tindakan::class);

        $tindakan = Tindakan::query()->create($request->validated());

        return new TindakanResource($tindakan);
    }

    public function show(Tindakan $tindakan): TindakanResource
    {
        Gate::authorize('view', $tindakan);

        return new TindakanResource($tindakan);
    }

    public function update(UpdateRequest $request, Tindakan $tindakan): TindakanResource
    {
        Gate::authorize('update', $tindakan);

        $tindakan->update($request->validated());

        return new TindakanResource($tindakan);
    }

    public function updateStatus(Request $request, Tindakan $tindakan): TindakanResource
    {
        Gate::authorize('updateStatus', $tindakan);

        $isActive = ! $tindakan->is_active;

        if ($request->has('is_active')) {
            $validated = $request->validate([
                'is_active' => ['required', 'boolean'],
            ]);
            $isActive = (bool) $validated['is_active'];
        }

        $tindakan->update(['is_active' => $isActive]);

        return new TindakanResource($tindakan);
    }

    /** @return array{total: int, aktif: int, nonaktif: int} */
    private function summaryCounts(): array
    {
        return [
            'total' => Tindakan::query()->count(),
            'aktif' => Tindakan::query()->where('is_active', true)->count(),
            'nonaktif' => Tindakan::query()->where('is_active', false)->count(),
        ];
    }
}
