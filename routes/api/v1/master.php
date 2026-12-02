<?php

use App\Http\Controllers\Api\V1\Master\JabatanController;
use App\Http\Controllers\Api\V1\Master\PegawaiController;
use App\Http\Controllers\Api\V1\Master\PegawaiDokumenController;
use App\Http\Controllers\Api\V1\Master\PendidikanController;
use App\Http\Controllers\Api\V1\Master\ProfesiController;
use App\Http\Controllers\Api\V1\Master\StatusKepegawaianController;
use App\Http\Controllers\Api\V1\Master\UnitKerjaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('v1/master')->name('master.')->group(function (): void {
    Route::get('pegawai/summary', [PegawaiController::class, 'summary'])->name('pegawai.summary');
    Route::get('pegawai/{pegawai}/foto', [PegawaiController::class, 'photo'])->name('pegawai.foto');
    Route::patch('pegawai/{pegawai}/nonaktif', [PegawaiController::class, 'deactivate'])->name('pegawai.nonaktif');
    Route::patch('pegawai/{pegawai}/aktif', [PegawaiController::class, 'activate'])->name('pegawai.aktif');
    Route::apiResource('pegawai', PegawaiController::class)->except(['destroy']);

    Route::get('pegawai/{pegawai}/dokumen', [PegawaiDokumenController::class, 'index'])->name('pegawai.dokumen.index');
    Route::post('pegawai/{pegawai}/dokumen', [PegawaiDokumenController::class, 'store'])->name('pegawai.dokumen.store');
    Route::put('pegawai/{pegawai}/dokumen/{dokumen}', [PegawaiDokumenController::class, 'update'])->name('pegawai.dokumen.update');
    Route::delete('pegawai/{pegawai}/dokumen/{dokumen}', [PegawaiDokumenController::class, 'destroy'])->name('pegawai.dokumen.destroy');
    Route::get('pegawai/{pegawai}/dokumen/{dokumen}/unduh', [PegawaiDokumenController::class, 'download'])->name('pegawai.dokumen.unduh');

    foreach ([
        'profesi' => ProfesiController::class,
        'jabatan' => JabatanController::class,
        'unit-kerja' => UnitKerjaController::class,
        'status-kepegawaian' => StatusKepegawaianController::class,
        'pendidikan' => PendidikanController::class,
    ] as $uri => $controller) {
        Route::patch("{$uri}/{id}/nonaktif", [$controller, 'deactivate'])->name("{$uri}.nonaktif");
        Route::patch("{$uri}/{id}/aktif", [$controller, 'activate'])->name("{$uri}.aktif");
        Route::apiResource($uri, $controller)->except(['show']);
    }
});
