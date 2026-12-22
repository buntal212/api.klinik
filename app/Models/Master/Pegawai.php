<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'kode_pegawai', 'nip', 'nik', 'ihs_number', 'sip', 'nama', 'gelar_depan', 'gelar_belakang', 'jenis_kelamin',
    'tempat_lahir', 'tanggal_lahir', 'agama', 'status_pernikahan', 'foto', 'no_hp', 'email',
    'alamat', 'rt', 'rw', 'kelurahan', 'kecamatan', 'kabupaten', 'provinsi', 'kode_pos',
    'status_kepegawaian_id', 'pendidikan_id', 'tanggal_masuk', 'tanggal_keluar', 'is_active',
])]
class Pegawai extends Model
{
    use SoftDeletes;

    public function profesi(): BelongsToMany
    {
        return $this->belongsToMany(Profesi::class, 'pegawai_profesi');
    }

    public function jabatan(): BelongsToMany
    {
        return $this->belongsToMany(Jabatan::class, 'pegawai_jabatan');
    }

    public function unitKerja(): BelongsToMany
    {
        return $this->belongsToMany(UnitKerja::class, 'pegawai_unit_kerja');
    }

    public function statusKepegawaian(): BelongsTo
    {
        return $this->belongsTo(StatusKepegawaian::class);
    }

    public function pendidikan(): BelongsTo
    {
        return $this->belongsTo(Pendidikan::class);
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(PegawaiDokumen::class);
    }

    public function namaLengkap(): string
    {
        $prefix = filled($this->gelar_depan) ? trim($this->gelar_depan).' ' : '';
        $suffix = filled($this->gelar_belakang) ? ', '.trim($this->gelar_belakang) : '';

        return trim($prefix.$this->nama.$suffix);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'tanggal_keluar' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
