<?php

namespace App\Policies\Master;

use App\Models\Master\Tarif;
use App\Models\User;

class TarifPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, Tarif $tarif): bool
    {
        return $user->exists;
    }

    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Tarif $tarif): bool
    {
        return $user->exists;
    }

    public function updateStatus(User $user, Tarif $tarif): bool
    {
        return $user->exists;
    }
}
