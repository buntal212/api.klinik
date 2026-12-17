<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'kode_kfa',
    'nama_obat',
    'jenis',
    'bentuk_sediaan',
    'kekuatan',
    'satuan',
    'harga',
    'is_active',
])]
class Obat extends Model
{
    /** @var list<string> */
    public const JENIS_OPTIONS = [
        'Farmasi',
        'Alkes',
    ];

    protected $table = 'obat';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
