<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Models\Master\Jabatan;

class JabatanController extends ReferenceController
{
    protected string $modelClass = Jabatan::class;
}
