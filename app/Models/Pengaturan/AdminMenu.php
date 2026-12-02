<?php

namespace App\Models\Pengaturan;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'deskripsi', 'icon', 'warna', 'route', 'urutan', 'aktif'])]
class AdminMenu extends Model
{
    /**
     * @return HasMany<AdminSub, $this>
     */
    public function subs(): HasMany
    {
        return $this->hasMany(AdminSub::class, 'menu_id');
    }

    /**
     * Filter hanya menu yang aktif.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Urutkan menu secara deterministik berdasarkan urutan dan id.
     */
    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'urutan' => 'integer',
        ];
    }
}
