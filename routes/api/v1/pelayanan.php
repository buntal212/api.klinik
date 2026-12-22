<?php

use App\Http\Controllers\Api\V1\Pelayanan\PelayananController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('v1/pelayanan')->name('pelayanan.')->group(function (): void {
    Route::get('kunjungan', [PelayananController::class, 'index'])->name('kunjungan.index');
    Route::get('kunjungan/summary', [PelayananController::class, 'summary'])->name('kunjungan.summary');
    Route::get('kunjungan/{visit}', [PelayananController::class, 'show'])->name('kunjungan.show');
    Route::patch('kunjungan/{visit}/status', [PelayananController::class, 'updateStatus'])->name('kunjungan.status');
    Route::post('kunjungan/{visit}/pemeriksaan', [PelayananController::class, 'saveExamination'])->name('kunjungan.pemeriksaan');

    Route::post('kunjungan/{visit}/asesmen-vital', [PelayananController::class, 'saveAsesmenVital'])->name('kunjungan.asesmen-vital');
    Route::post('kunjungan/{visit}/soap', [PelayananController::class, 'saveSoap'])->name('kunjungan.soap');
    Route::post('kunjungan/{visit}/diagnosa-tindakan', [PelayananController::class, 'saveDiagnosaTindakan'])->name('kunjungan.diagnosa-tindakan');
    Route::post('kunjungan/{visit}/resep', [PelayananController::class, 'saveResep'])->name('kunjungan.resep');
    Route::post('kunjungan/{visit}/order-lab', [PelayananController::class, 'saveOrderLab'])->name('kunjungan.order-lab.store');
    Route::delete('kunjungan/{visit}/order-lab/{order}', [PelayananController::class, 'deleteOrderLab'])->name('kunjungan.order-lab.destroy');
    Route::post('kunjungan/{visit}/tindak-lanjut', [PelayananController::class, 'saveTindakLanjut'])->name('kunjungan.tindak-lanjut');
});
