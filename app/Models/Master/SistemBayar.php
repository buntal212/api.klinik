<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'kode_sistem_bayar',
    'nama_sistem_bayar',
    'jenis',
    'kode_bpjs',
    'deskripsi',
    'is_active',
])]
class SistemBayar extends Model
{
    /** @var list<string> */
    public const JENIS_OPTIONS = [
        'Mandiri',
        'Jaminan',
        'Asuransi',
        'Perusahaan',
        'Gratis',
    ];

    protected $table = 'sistem_bayar';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
