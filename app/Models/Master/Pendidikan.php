<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'is_active'])]
class Pendidikan extends Model
{
    protected $table = 'master_pendidikans';

    public function pegawais(): HasMany
    {
        return $this->hasMany(Pegawai::class);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
