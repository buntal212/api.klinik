<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Models\Master\Profesi;

class ProfesiController extends ReferenceController
{
    protected string $modelClass = Profesi::class;
}
