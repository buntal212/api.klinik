<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['kode', 'nama', 'is_active'])]
class UnitKerja extends Model
{
    protected $table = 'master_unit_kerjas';

    public function pegawais(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'pegawai_unit_kerja');
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
