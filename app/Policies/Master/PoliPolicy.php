<?php

namespace App\Policies\Master;

use App\Models\Master\Poli;
use App\Models\User;

class PoliPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, Poli $poli): bool
    {
        return $user->exists;
    }

    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Poli $poli): bool
    {
        return $user->exists;
    }

    public function updateStatus(User $user, Poli $poli): bool
    {
        return $user->exists;
    }
}
