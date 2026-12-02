<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'kode_poli',
    'nama_poli',
    'kode_bpjs',
    'kode_satu_sehat',
    'deskripsi',
    'is_active',
])]
class Poli extends Model
{
    protected $table = 'poli';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
