<?php

namespace App\Policies\Master;

use App\Models\Master\Tindakan;
use App\Models\User;

class TindakanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, Tindakan $tindakan): bool
    {
        return $user->exists;
    }

    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, Tindakan $tindakan): bool
    {
        return $user->exists;
    }

    public function updateStatus(User $user, Tindakan $tindakan): bool
    {
        return $user->exists;
    }
}
