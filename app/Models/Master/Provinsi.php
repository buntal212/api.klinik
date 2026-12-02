<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama'])]
class Provinsi extends Model
{
    protected $table = 'provinsi';

    protected $primaryKey = 'kode';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    public function kabupatens(): HasMany
    {
        return $this->hasMany(Kabupaten::class, 'provinsi_kode', 'kode');
    }
}
