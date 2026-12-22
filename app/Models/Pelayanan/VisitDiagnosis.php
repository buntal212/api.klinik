<?php

namespace App\Models\Pelayanan;

use App\Models\Master\Diagnosa;
use App\Models\Pendaftaran\PatientVisit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'patient_visit_id',
    'diagnosa_id',
    'jenis',
    'status_kasus',
    'catatan',
    'satusehat_condition_id',
])]
class VisitDiagnosis extends Model
{
    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class, 'patient_visit_id');
    }

    public function diagnosa(): BelongsTo
    {
        return $this->belongsTo(Diagnosa::class, 'diagnosa_id');
    }
}
