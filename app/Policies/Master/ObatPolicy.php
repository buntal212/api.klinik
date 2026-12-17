<?php

namespace App\Policies\Master;

use App\Models\Master\Obat;
use App\Models\User;

class ObatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, Obat $obat): bool
    {
        return $user->exists;
    }

    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Obat $obat): bool
    {
        return $user->exists;
    }

    public function updateStatus(User $user, Obat $obat): bool
    {
        return $user->exists;
    }
}
