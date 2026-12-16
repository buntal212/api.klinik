<?php

namespace App\Models\Pendaftaran;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['patient_id', 'changed_by', 'changes', 'changed_at'])]
class PatientIdentityAudit extends Model
{
    protected function casts(): array
    {
        return ['changes' => 'encrypted:array', 'changed_at' => 'datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'changed_by');
    }
}
