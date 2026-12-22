<?php

namespace App\Models\Pelayanan;

use App\Models\Master\Tarif;
use App\Models\Master\Tindakan;
use App\Models\Pendaftaran\PatientVisit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'patient_visit_id',
    'tindakan_id',
    'tarif_id',
    'jumlah',
    'harga',
    'catatan',
    'satusehat_procedure_id',
])]
class VisitProcedure extends Model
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

    public function tindakan(): BelongsTo
    {
        return $this->belongsTo(Tindakan::class, 'tindakan_id');
    }

    public function tarif(): BelongsTo
    {
        return $this->belongsTo(Tarif::class, 'tarif_id');
    }
}
