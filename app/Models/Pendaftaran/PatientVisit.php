<?php

namespace App\Models\Pendaftaran;

use App\Models\Master\Pegawai;
use App\Models\Master\Poli;
use App\Models\Master\SistemBayar;
use App\Models\Pelayanan\VisitDiagnosis;
use App\Models\Pelayanan\VisitExamination;
use App\Models\Pelayanan\VisitLabOrder;
use App\Models\Pelayanan\VisitPrescription;
use App\Models\Pelayanan\VisitProcedure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Transaksi kunjungan sekaligus snapshot identitas dan demografi pasien
 * pada saat kunjungan dibuat. Kolom snapshot tidak boleh ditimpa ketika
 * data induk pasien diperbarui.
 */
#[Fillable([
    'visit_number', 'patient_id', 'visit_date', 'registration_time', 'encounter_start', 'encounter_end',
    'visit_type', 'visit_method', 'poli_id', 'practitioner_id', 'sistem_bayar_id', 'insurance_type',
    'insurance_number', 'referral_number', 'no_sep', 'no_kunjungan_pcare', 'chief_complaint',
    'registration_status', 'encounter_status', 'status_pulang', 'kd_status_pulang_bpjs',
    'tgl_kontrol_ulang', 'faskes_rujukan', 'poli_rujukan', 'catatan_tindak_lanjut',
    'satusehat_encounter_id', 'created_by',
    'patient_name', 'patient_nik', 'patient_gender', 'patient_birth_date', 'patient_birth_place',
    'age_years', 'age_months', 'age_days', 'patient_phone', 'patient_email', 'patient_address',
    'patient_rt', 'patient_rw', 'patient_province_id', 'patient_regency_id', 'patient_district_id',
    'patient_village_id', 'patient_postal_code', 'patient_religion', 'patient_occupation',
    'patient_education', 'patient_marital_status', 'patient_citizenship', 'patient_responsible_person',
    'patient_responsible_person_relation', 'patient_responsible_person_phone',
])]
class PatientVisit extends Model
{
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'patient_birth_date' => 'date',
            'tgl_kontrol_ulang' => 'date',
            'encounter_start' => 'datetime',
            'encounter_end' => 'datetime',
            'insurance_number' => 'encrypted',
            'referral_number' => 'encrypted',
            'chief_complaint' => 'encrypted',
            'patient_nik' => 'encrypted',
            'patient_phone' => 'encrypted',
            'patient_email' => 'encrypted',
            'patient_address' => 'encrypted',
            'patient_religion' => 'encrypted',
            'patient_occupation' => 'encrypted',
            'patient_education' => 'encrypted',
            'patient_responsible_person' => 'encrypted',
            'patient_responsible_person_phone' => 'encrypted',
            'age_years' => 'integer',
            'age_months' => 'integer',
            'age_days' => 'integer',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class);
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'practitioner_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(SistemBayar::class, 'sistem_bayar_id');
    }

    public function examination(): HasOne
    {
        return $this->hasOne(VisitExamination::class, 'patient_visit_id');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(VisitDiagnosis::class, 'patient_visit_id');
    }

    public function procedures(): HasMany
    {
        return $this->hasMany(VisitProcedure::class, 'patient_visit_id');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(VisitPrescription::class, 'patient_visit_id');
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(VisitLabOrder::class, 'patient_visit_id');
    }
}
