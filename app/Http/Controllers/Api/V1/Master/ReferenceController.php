<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\MasterDataRequest;
use App\Http\Resources\Api\V1\Master\MasterDataResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

abstract class ReferenceController extends Controller
{
    /** @var class-string<Model> */
    protected string $modelClass;

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $search = trim((string) $request->input('search', ''));

        $items = ($this->modelClass)::query()
            ->withCount('pegawais')
            ->when($request->boolean('active_only'), fn ($query) => $query->where('is_active', true))
            ->when(
                $request->has('is_active') && $request->input('is_active') !== null && $request->input('is_active') !== '',
                fn ($query) => $query->where('is_active', $request->boolean('is_active'))
            )
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(fn ($builder) => $builder
                    ->where('nama', 'like', $like)
                    ->orWhere('kode', 'like', $like));
            })
            ->orderBy('nama')
            ->paginate($perPage);

        return MasterDataResource::collection($items);
    }

    public function store(MasterDataRequest $request): MasterDataResource
    {
        $data = $request->validated();

        $this->ensureUniqueKode($data['kode']);

        $item = ($this->modelClass)::query()->create([
            'kode' => trim($data['kode']),
            'nama' => trim($data['nama']),
            'is_active' => $data['is_active'] ?? true,
        ]);

        return new MasterDataResource($item->loadCount('pegawais'));
    }

    public function update(MasterDataRequest $request, int $id): MasterDataResource
    {
        $item = ($this->modelClass)::query()->findOrFail($id);
        $data = $request->validated();

        $this->ensureUniqueKode($data['kode'], $item->id);

        $item->update([
            'kode' => trim($data['kode']),
            'nama' => trim($data['nama']),
            'is_active' => $data['is_active'] ?? $item->is_active,
        ]);

        return new MasterDataResource($item->refresh()->loadCount('pegawais'));
    }

    public function deactivate(int $id): MasterDataResource
    {
        $item = ($this->modelClass)::query()->findOrFail($id);
        $item->update(['is_active' => false]);

        return new MasterDataResource($item->refresh()->loadCount('pegawais'));
    }

    public function activate(int $id): MasterDataResource
    {
        $item = ($this->modelClass)::query()->findOrFail($id);
        $item->update(['is_active' => true]);

        return new MasterDataResource($item->refresh()->loadCount('pegawais'));
    }

    public function destroy(int $id): JsonResponse
    {
        $item = ($this->modelClass)::query()->findOrFail($id);

        if ($item->pegawais()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Data sudah digunakan oleh pegawai dan tidak dapat dihapus. Silakan nonaktifkan data ini.',
            ], 422);
        }

        $item->delete();

        return response()->json(status: 204);
    }

    private function ensureUniqueKode(string $kode, ?int $exceptId = null): void
    {
        $exists = ($this->modelClass)::query()
            ->where('kode', trim($kode))
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['kode' => ['Kode sudah digunakan.']]);
        }
    }
}
