<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Kabupaten;
use App\Models\Master\Kecamatan;
use App\Models\Master\Kelurahan;
use App\Models\Master\Provinsi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class WilayahController extends Controller
{
    public function summary(): JsonResponse
    {
        return response()->json([
            'provinsi' => Provinsi::query()->count(),
            'kabupaten' => Kabupaten::query()->count(),
            'kecamatan' => Kecamatan::query()->count(),
            'kelurahan' => Kelurahan::query()->count(),
        ]);
    }

    public function provinsi(Request $request): AnonymousResourceCollection
    {
        return $this->paginateLevel(Provinsi::query(), $request);
    }

    public function kabupaten(Request $request): AnonymousResourceCollection
    {
        $provinsiKode = trim((string) $request->input('provinsi_kode', ''));

        $query = Kabupaten::query()
            ->with('provinsi:kode,nama')
            ->when($provinsiKode !== '', fn (Builder $builder) => $builder->where('provinsi_kode', $provinsiKode));

        return $this->paginateLevel($query, $request);
    }

    public function kecamatan(Request $request): AnonymousResourceCollection
    {
        $provinsiKode = trim((string) $request->input('provinsi_kode', ''));
        $kabupatenKode = trim((string) $request->input('kabupaten_kode', ''));

        $query = Kecamatan::query()
            ->with('kabupaten:kode,provinsi_kode,nama', 'kabupaten.provinsi:kode,nama')
            ->when($kabupatenKode !== '', fn (Builder $builder) => $builder->where('kabupaten_kode', $kabupatenKode))
            ->when(
                $kabupatenKode === '' && $provinsiKode !== '',
                fn (Builder $builder) => $builder->whereHas('kabupaten', fn (Builder $rel) => $rel->where('provinsi_kode', $provinsiKode))
            );

        return $this->paginateLevel($query, $request);
    }

    public function kelurahan(Request $request): AnonymousResourceCollection
    {
        $provinsiKode = trim((string) $request->input('provinsi_kode', ''));
        $kabupatenKode = trim((string) $request->input('kabupaten_kode', ''));
        $kecamatanKode = trim((string) $request->input('kecamatan_kode', ''));

        $query = Kelurahan::query()
            ->with('kecamatan:kode,kabupaten_kode,nama', 'kecamatan.kabupaten:kode,provinsi_kode,nama', 'kecamatan.kabupaten.provinsi:kode,nama')
            ->when($kecamatanKode !== '', fn (Builder $builder) => $builder->where('kecamatan_kode', $kecamatanKode))
            ->when(
                $kecamatanKode === '' && $kabupatenKode !== '',
                fn (Builder $builder) => $builder->whereHas('kecamatan', fn (Builder $rel) => $rel->where('kabupaten_kode', $kabupatenKode))
            )
            ->when(
                $kecamatanKode === '' && $kabupatenKode === '' && $provinsiKode !== '',
                fn (Builder $builder) => $builder->whereHas('kecamatan.kabupaten', fn (Builder $rel) => $rel->where('provinsi_kode', $provinsiKode))
            );

        return $this->paginateLevel($query, $request);
    }

    private function paginateLevel(Builder $query, Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 25), 1), 100);
        $search = trim((string) $request->input('search', ''));

        $paginator = $query
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $like = '%'.$search.'%';
                $builder->where(fn (Builder $nested) => $nested
                    ->where('kode', 'like', $like)
                    ->orWhere('nama', 'like', $like));
            })
            ->orderBy('kode')
            ->paginate($perPage);

        return JsonResource::collection($paginator);
    }
}
