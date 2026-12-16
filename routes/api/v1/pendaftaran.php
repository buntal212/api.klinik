<?php

use App\Http\Controllers\Api\V1\Pendaftaran\MasterPasienController;
use App\Http\Controllers\Api\V1\Pendaftaran\PatientRegistrationController;
use App\Http\Controllers\Api\V1\Pendaftaran\RiwayatPendaftaranController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('v1/pendaftaran')->name('pendaftaran.')->group(function (): void {
    Route::get('options', [PatientRegistrationController::class, 'options'])->name('options');
    Route::get('pasien', [MasterPasienController::class, 'index'])->name('pasien.index');
    Route::get('pasien/search', [PatientRegistrationController::class, 'search'])->name('pasien.search');
    Route::get('pasien/{patient}', [PatientRegistrationController::class, 'show'])->name('pasien.show');
    Route::get('kunjungan', [RiwayatPendaftaranController::class, 'index'])->name('kunjungan.index');
    Route::get('kunjungan/{visit}', [RiwayatPendaftaranController::class, 'show'])->name('kunjungan.show');
    Route::post('kunjungan', [PatientRegistrationController::class, 'store'])->name('kunjungan.store');
});
