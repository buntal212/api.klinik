<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pegawai_id', 'jenis_dokumen', 'nomor_dokumen', 'tanggal_terbit', 'tanggal_berakhir',
    'file_dokumen', 'instansi_penerbit', 'keterangan',
])]
class PegawaiDokumen extends Model
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_MENDEKATI_KEDALUWARSA = 'mendekati_kedaluwarsa';

    public const STATUS_KEDALUWARSA = 'kedaluwarsa';

    public const STATUS_TANPA_BATAS = 'tanpa_batas';

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function statusDokumen(): string
    {
        if ($this->tanggal_berakhir === null) {
            return self::STATUS_TANPA_BATAS;
        }

        $today = now()->startOfDay();

        if ($today->greaterThan($this->tanggal_berakhir)) {
            return self::STATUS_KEDALUWARSA;
        }

        if ($today->copy()->addDays(30)->greaterThanOrEqualTo($this->tanggal_berakhir)) {
            return self::STATUS_MENDEKATI_KEDALUWARSA;
        }

        return self::STATUS_AKTIF;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
            'tanggal_berakhir' => 'date',
        ];
    }
}
