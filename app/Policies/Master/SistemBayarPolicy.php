<?php

namespace App\Policies\Master;

use App\Models\Master\SistemBayar;
use App\Models\User;

class SistemBayarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, SistemBayar $sistemBayar): bool
    {
        return $user->exists;
    }

    public function create(User $user): bool
    {
        return $user->exists;
    }

    public function update(User $user, SistemBayar $sistemBayar): bool
    {
        return $user->exists;
    }

    public function updateStatus(User $user, SistemBayar $sistemBayar): bool
    {
        return $user->exists;
    }
}
