<?php

namespace App\Models\Pendaftaran;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'medical_record_number',
    'nik',
    'name',
    'gender',
    'birth_place',
    'birth_date',
    'age_years',
    'age_months',
    'age_days',
    'active',
    'deceased_boolean',
    'deceased_date_time',
    'marital_status',
    'citizenship',
    'ihs_number',
    'phone',
    'email',
    'address',
    'rt',
    'rw',
    'province_id',
    'regency_id',
    'district_id',
    'village_id',
    'postal_code',
    'religion',
    'occupation',
    'education',
    'responsible_person',
    'responsible_person_relation',
    'responsible_person_phone',
])]
class Patient extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'age_years' => 'integer',
            'age_months' => 'integer',
            'age_days' => 'integer',
            'deceased_date_time' => 'datetime',
            'active' => 'boolean',
            'deceased_boolean' => 'boolean',
            'phone' => 'encrypted',
            'email' => 'encrypted',
            'address' => 'encrypted',
            'responsible_person' => 'encrypted',
            'responsible_person_phone' => 'encrypted',
        ];
    }

    public function visits(): HasMany
    {
        return $this->hasMany(PatientVisit::class);
    }

    public function identityAudits(): HasMany
    {
        return $this->hasMany(PatientIdentityAudit::class);
    }
}
