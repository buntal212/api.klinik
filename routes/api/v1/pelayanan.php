<?php

use App\Http\Controllers\Api\V1\Pelayanan\PelayananController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('v1/pelayanan')->name('pelayanan.')->group(function (): void {
    Route::get('kunjungan', [PelayananController::class, 'index'])->name('kunjungan.index');
    Route::get('kunjungan/summary', [PelayananController::class, 'summary'])->name('kunjungan.summary');
    Route::get('kunjungan/{visit}', [PelayananController::class, 'show'])->name('kunjungan.show');
    Route::patch('kunjungan/{visit}/status', [PelayananController::class, 'updateStatus'])->name('kunjungan.status');
    Route::post('kunjungan/{visit}/pemeriksaan', [PelayananController::class, 'saveExamination'])->name('kunjungan.pemeriksaan');
});
