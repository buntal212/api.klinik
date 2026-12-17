<?php

namespace App\Providers;

use App\Models\Master\Diagnosa;
use App\Models\Master\Obat;
use App\Models\Master\Pegawai;
use App\Models\Master\Poli;
use App\Models\Master\SistemBayar;
use App\Models\Master\Tarif;
use App\Models\Master\Tindakan;
use App\Models\Pendaftaran\Patient;
use App\Policies\Master\DiagnosaPolicy;
use App\Policies\Master\ObatPolicy;
use App\Policies\Master\PegawaiPolicy;
use App\Policies\Master\PoliPolicy;
use App\Policies\Master\SistemBayarPolicy;
use App\Policies\Master\TarifPolicy;
use App\Policies\Master\TindakanPolicy;
use App\Policies\Pendaftaran\PatientPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Diagnosa::class, DiagnosaPolicy::class);
        Gate::policy(Tindakan::class, TindakanPolicy::class);
        Gate::policy(Obat::class, ObatPolicy::class);
        Gate::policy(Tarif::class, TarifPolicy::class);
        Gate::policy(Pegawai::class, PegawaiPolicy::class);
        Gate::policy(Poli::class, PoliPolicy::class);
        Gate::policy(SistemBayar::class, SistemBayarPolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
    }
}
