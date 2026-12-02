<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['kode', 'nama', 'is_active'])]
class Profesi extends Model
{
    protected $table = 'master_profesis';

    public function pegawais(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'pegawai_profesi');
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
