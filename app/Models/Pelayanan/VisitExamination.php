<?php

namespace App\Models\Pelayanan;

use App\Models\Pendaftaran\PatientVisit;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'patient_visit_id',
    'vital_signs',
    'subjective',
    'objective',
    'assessment',
    'plan',
    'examined_by',
    'examined_at',
])]
class VisitExamination extends Model
{
    protected function casts(): array
    {
        return [
            'vital_signs' => 'array',
            'examined_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class, 'patient_visit_id');
    }

    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examined_by');
    }
}
