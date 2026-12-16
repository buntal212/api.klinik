<?php

namespace App\Providers;

use App\Models\Master\Pegawai;
use App\Models\Master\Poli;
use App\Models\Master\SistemBayar;
use App\Models\Pendaftaran\Patient;
use App\Policies\Master\PegawaiPolicy;
use App\Policies\Master\PoliPolicy;
use App\Policies\Master\SistemBayarPolicy;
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
        Gate::policy(Pegawai::class, PegawaiPolicy::class);
        Gate::policy(Poli::class, PoliPolicy::class);
        Gate::policy(SistemBayar::class, SistemBayarPolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
    }
}
