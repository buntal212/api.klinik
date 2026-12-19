<?php

namespace App\Models\Pelayanan;

use App\Models\Master\Obat;
use App\Models\Pendaftaran\PatientVisit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'patient_visit_id',
    'obat_id',
    'jumlah',
    'aturan_pakai',
    'catatan',
    'harga',
])]
class VisitPrescription extends Model
{
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga' => 'decimal:2',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class, 'patient_visit_id');
    }

    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class, 'obat_id');
    }
}
