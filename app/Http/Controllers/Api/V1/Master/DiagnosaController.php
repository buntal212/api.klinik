<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Diagnosa\StoreRequest;
use App\Http\Requests\Master\Diagnosa\UpdateRequest;
use App\Http\Resources\Api\V1\Master\DiagnosaResource;
use App\Models\Master\Diagnosa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DiagnosaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Diagnosa::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim((string) $request->input('search', ''));
        $kategori = trim((string) $request->input('kategori', ''));

        $items = Diagnosa::query()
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

        return DiagnosaResource::collection($items)->additional([
            'summary' => $this->summaryCounts(),
        ]);
    }

    public function summary(): JsonResponse
    {
        Gate::authorize('viewAny', Diagnosa::class);

        return response()->json($this->summaryCounts());
    }

    public function store(StoreRequest $request): DiagnosaResource
    {
        Gate::authorize('create', Diagnosa::class);

        $diagnosa = Diagnosa::query()->create($request->validated());

        return new DiagnosaResource($diagnosa);
    }

    public function show(Diagnosa $diagnosa): DiagnosaResource
    {
        Gate::authorize('view', $diagnosa);

        return new DiagnosaResource($diagnosa);
    }

    public function update(UpdateRequest $request, Diagnosa $diagnosa): DiagnosaResource
    {
        Gate::authorize('update', $diagnosa);

        $diagnosa->update($request->validated());

        return new DiagnosaResource($diagnosa);
    }

    public function updateStatus(Request $request, Diagnosa $diagnosa): DiagnosaResource
    {
        Gate::authorize('updateStatus', $diagnosa);

        $isActive = ! $diagnosa->is_active;

        if ($request->has('is_active')) {
            $validated = $request->validate([
                'is_active' => ['required', 'boolean'],
            ]);
            $isActive = (bool) $validated['is_active'];
        }

        $diagnosa->update(['is_active' => $isActive]);

        return new DiagnosaResource($diagnosa);
    }

    /** @return array{total: int, aktif: int, nonaktif: int} */
    private function summaryCounts(): array
    {
        return [
            'total' => Diagnosa::query()->count(),
            'aktif' => Diagnosa::query()->where('is_active', true)->count(),
            'nonaktif' => Diagnosa::query()->where('is_active', false)->count(),
        ];
    }
}
