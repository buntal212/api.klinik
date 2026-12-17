<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kode_tarif',
    'nama_tarif',
    'jenis',
    'tindakan_id',
    'harga',
    'keterangan',
    'is_active',
])]
class Tarif extends Model
{
    /** @var list<string> */
    public const JENIS_OPTIONS = [
        'Tindakan',
        'Obat',
        'Kamar',
        'Administrasi',
        'Laboratorium',
        'Radiologi',
        'Lainnya',
    ];

    protected $table = 'tarif';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Tindakan, $this> */
    public function tindakan(): BelongsTo
    {
        return $this->belongsTo(Tindakan::class);
    }
}
