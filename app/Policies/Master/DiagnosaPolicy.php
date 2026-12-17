<?php

namespace App\Policies\Master;

use App\Models\Master\Diagnosa;
use App\Models\User;

class DiagnosaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, Diagnosa $diagnosa): bool
    {
        return $user->exists;
    }

    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Diagnosa $diagnosa): bool
    {
        return $user->exists;
    }

    public function updateStatus(User $user, Diagnosa $diagnosa): bool
    {
        return $user->exists;
    }
}
