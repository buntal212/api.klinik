<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Pegawai\PegawaiDokumenRequest;
use App\Http\Resources\Api\V1\Master\PegawaiDokumenResource;
use App\Models\Master\Pegawai;
use App\Models\Master\PegawaiDokumen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiDokumenController extends Controller
{
    public function index(Pegawai $pegawai): AnonymousResourceCollection
    {
        Gate::authorize('view', $pegawai);

        return PegawaiDokumenResource::collection(
            $pegawai->dokumen()->orderByDesc('id')->get()
        );
    }

    public function store(PegawaiDokumenRequest $request, Pegawai $pegawai): PegawaiDokumenResource
    {
        Gate::authorize('manageDokumen', $pegawai);

        $data = $request->validated();

        if ($request->hasFile('file_dokumen')) {
            $data['file_dokumen'] = $request->file('file_dokumen')->store('pegawai/dokumen', 'local');
        }

        return new PegawaiDokumenResource($pegawai->dokumen()->create($data));
    }

    public function update(PegawaiDokumenRequest $request, Pegawai $pegawai, PegawaiDokumen $dokumen): PegawaiDokumenResource
    {
        Gate::authorize('manageDokumen', $pegawai);
        abort_unless($dokumen->pegawai_id === $pegawai->id, 404);

        $data = $request->validated();

        if ($request->hasFile('file_dokumen')) {
            if (filled($dokumen->file_dokumen)) {
                Storage::disk('local')->delete($dokumen->file_dokumen);
            }
            $data['file_dokumen'] = $request->file('file_dokumen')->store('pegawai/dokumen', 'local');
        }

        $dokumen->update($data);

        return new PegawaiDokumenResource($dokumen->refresh());
    }

    public function destroy(Pegawai $pegawai, PegawaiDokumen $dokumen): JsonResponse
    {
        Gate::authorize('manageDokumen', $pegawai);
        abort_unless($dokumen->pegawai_id === $pegawai->id, 404);

        if (filled($dokumen->file_dokumen)) {
            Storage::disk('local')->delete($dokumen->file_dokumen);
        }

        $dokumen->delete();

        return response()->json(status: 204);
    }

    public function download(Request $request, Pegawai $pegawai, PegawaiDokumen $dokumen): StreamedResponse
    {
        Gate::authorize('downloadDokumen', [$pegawai, $dokumen]);

        abort_unless(
            $dokumen->pegawai_id === $pegawai->id
                && filled($dokumen->file_dokumen)
                && Storage::disk('local')->exists($dokumen->file_dokumen),
            404
        );

        if ($request->boolean('inline')) {
            return Storage::disk('local')->response($dokumen->file_dokumen);
        }

        return Storage::disk('local')->download($dokumen->file_dokumen);
    }
}
