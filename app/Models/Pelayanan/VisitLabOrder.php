<?php

namespace App\Models\Pelayanan;

use App\Models\Pendaftaran\PatientVisit;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'patient_visit_id',
    'jenis',
    'nama_pemeriksaan',
    'kode_loinc',
    'prioritas',
    'catatan_klinis',
    'status',
    'hasil',
    'nilai_rujukan',
    'satuan_hasil',
    'satusehat_service_request_id',
    'satusehat_diagnostic_report_id',
    'ordered_by',
    'ordered_at',
    'resulted_at',
])]
class VisitLabOrder extends Model
{
    protected function casts(): array
    {
        return [
            'ordered_at' => 'datetime',
            'resulted_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class, 'patient_visit_id');
    }

    public function orderer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }
}
