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
    'riwayat_penyakit_sekarang',
    'riwayat_penyakit_dahulu',
    'riwayat_penyakit_keluarga',
    'riwayat_pengobatan',
    'lama_sakit_hari',
    'allergies_json',
    'objective',
    'kesadaran',
    'kd_sadar_bpjs',
    'lingkar_perut',
    'imt',
    'pemeriksaan_fisik_json',
    'assessment',
    'prognosa',
    'plan',
    'edukasi',
    'examined_by',
    'examined_at',
])]
class VisitExamination extends Model
{
    protected function casts(): array
    {
        return [
            'vital_signs' => 'array',
            'lama_sakit_hari' => 'integer',
            'lingkar_perut' => 'decimal:2',
            'imt' => 'decimal:2',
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
