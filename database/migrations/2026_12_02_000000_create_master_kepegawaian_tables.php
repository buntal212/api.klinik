<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'master_profesis',
            'master_jabatans',
            'master_unit_kerjas',
            'master_status_kepegawaians',
            'master_pendidikans',
        ] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->string('kode', 50)->unique();
                $table->string('nama');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('master_pendidikans');
        Schema::dropIfExists('master_status_kepegawaians');
        Schema::dropIfExists('master_unit_kerjas');
        Schema::dropIfExists('master_jabatans');
        Schema::dropIfExists('master_profesis');
    }
};
