<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Pegawai\PegawaiRequest;
use App\Http\Resources\Api\V1\Master\PegawaiResource;
use App\Models\Master\Pegawai;
use App\Services\Master\PegawaiService;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Pegawai::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $search = trim((string) $request->input('search', ''));

        $pegawais = Pegawai::query()
            ->with($this->relations())
            ->withCount('dokumen')
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(fn ($builder) => $builder
                    ->where('nama', 'like', $like)
                    ->orWhere('kode_pegawai', 'like', $like)
                    ->orWhere('nip', 'like', $like));
            })
            ->when($request->integer('profesi_id'), fn ($query, $id) => $query->whereExists(function (QueryBuilder $query) use ($id): void {
                $query->from('pegawai_profesi')
                    ->whereColumn('pegawai_profesi.pegawai_id', 'pegawais.id')
                    ->where('pegawai_profesi.profesi_id', $id);
            }))
            ->when($request->integer('jabatan_id'), fn ($query, $id) => $query->whereExists(function (QueryBuilder $query) use ($id): void {
                $query->from('pegawai_jabatan')
                    ->whereColumn('pegawai_jabatan.pegawai_id', 'pegawais.id')
                    ->where('pegawai_jabatan.jabatan_id', $id);
            }))
            ->when($request->integer('unit_kerja_id'), fn ($query, $id) => $query->whereExists(function (QueryBuilder $query) use ($id): void {
                $query->from('pegawai_unit_kerja')
                    ->whereColumn('pegawai_unit_kerja.pegawai_id', 'pegawais.id')
                    ->where('pegawai_unit_kerja.unit_kerja_id', $id);
            }))
            ->when($request->integer('status_kepegawaian_id'), fn ($query, $id) => $query->where('status_kepegawaian_id', $id))
            ->when(
                $request->has('is_active') && $request->input('is_active') !== null && $request->input('is_active') !== '',
                fn ($query) => $query->where('is_active', $request->boolean('is_active'))
            )
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate($perPage);

        return PegawaiResource::collection($pegawais);
    }

    public function summary(): JsonResponse
    {
        Gate::authorize('viewAny', Pegawai::class);

        return response()->json([
            'total' => Pegawai::query()->count(),
            'aktif' => Pegawai::query()->where('is_active', true)->count(),
            'nonaktif' => Pegawai::query()->where('is_active', false)->count(),
            'tenaga_kesehatan' => Pegawai::query()->whereExists(function (QueryBuilder $query): void {
                $query->from('pegawai_profesi')
                    ->whereColumn('pegawai_profesi.pegawai_id', 'pegawais.id');
            })->count(),
        ]);
    }

    public function store(PegawaiRequest $request, PegawaiService $service): PegawaiResource
    {
        Gate::authorize('create', Pegawai::class);

        $data = $request->validated();

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('pegawai/foto', 'local');
        }

        $pegawai = $service->create($data);

        return new PegawaiResource($pegawai->load([...$this->relations(), 'dokumen'])->loadCount('dokumen'));
    }

    public function show(Pegawai $pegawai): PegawaiResource
    {
        Gate::authorize('view', $pegawai);

        return new PegawaiResource($pegawai->load([...$this->relations(), 'dokumen'])->loadCount('dokumen'));
    }

    public function update(PegawaiRequest $request, Pegawai $pegawai, PegawaiService $service): PegawaiResource
    {
        Gate::authorize('update', $pegawai);

        $data = $request->validated();

        if ($request->hasFile('foto')) {
            if (filled($pegawai->foto)) {
                Storage::disk('local')->delete($pegawai->foto);
            }
            $data['foto'] = $request->file('foto')->store('pegawai/foto', 'local');
        } elseif ($request->boolean('remove_foto')) {
            if (filled($pegawai->foto)) {
                Storage::disk('local')->delete($pegawai->foto);
            }
            $data['foto'] = null;
        }

        $updated = $service->update($pegawai, $data);

        return new PegawaiResource($updated->load([...$this->relations(), 'dokumen'])->loadCount('dokumen'));
    }

    public function deactivate(Pegawai $pegawai): PegawaiResource
    {
        Gate::authorize('deactivate', $pegawai);

        $pegawai->update(['is_active' => false]);

        return new PegawaiResource($pegawai->refresh()->load($this->relations())->loadCount('dokumen'));
    }

    public function activate(Pegawai $pegawai): PegawaiResource
    {
        Gate::authorize('deactivate', $pegawai);

        $pegawai->update(['is_active' => true]);

        return new PegawaiResource($pegawai->refresh()->load($this->relations())->loadCount('dokumen'));
    }

    public function photo(Pegawai $pegawai): StreamedResponse
    {
        Gate::authorize('viewPhoto', $pegawai);

        abort_unless(filled($pegawai->foto) && Storage::disk('local')->exists($pegawai->foto), 404);

        return Storage::disk('local')->response($pegawai->foto);
    }

    /** @return list<string> */
    private function relations(): array
    {
        return ['profesi', 'jabatan', 'unitKerja', 'statusKepegawaian', 'pendidikan'];
    }
}
