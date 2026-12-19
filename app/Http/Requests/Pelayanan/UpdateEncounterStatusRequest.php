<?php

namespace App\Http\Requests\Pelayanan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEncounterStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'encounter_status' => ['required', 'in:planned,arrived,in-progress,finished,cancelled'],
        ];
    }
}
