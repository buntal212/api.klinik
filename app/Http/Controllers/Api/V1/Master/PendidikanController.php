<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Models\Master\Pendidikan;

class PendidikanController extends ReferenceController
{
    protected string $modelClass = Pendidikan::class;
}
