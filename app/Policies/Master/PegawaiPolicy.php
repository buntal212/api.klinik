<?php

namespace App\Policies\Master;

use App\Models\Master\Pegawai;
use App\Models\Master\PegawaiDokumen;
use App\Models\User;

class PegawaiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, Pegawai $pegawai): bool
    {
        return $user->exists;
    }

    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Pegawai $pegawai): bool
    {
        return $user->exists;
    }

    public function deactivate(User $user, Pegawai $pegawai): bool
    {
        return $user->exists;
    }

    public function viewPhoto(User $user, Pegawai $pegawai): bool
    {
        return $user->exists;
    }

    public function manageDokumen(User $user, Pegawai $pegawai): bool
    {
        return $user->exists;
    }

    public function downloadDokumen(User $user, Pegawai $pegawai, PegawaiDokumen $dokumen): bool
    {
        return $user->exists && $dokumen->pegawai_id === $pegawai->id;
    }
}
