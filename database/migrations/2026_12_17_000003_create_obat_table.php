<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obat', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('kode_kfa', 30)->unique();
            $table->string('nama_obat', 255)->index();
            $table->string('jenis', 20)->index();
            $table->string('bentuk_sediaan', 100)->nullable();
            $table->string('kekuatan', 100)->nullable();
            $table->string('satuan', 50)->nullable();
            $table->decimal('harga', 14, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['jenis', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obat');
    }
};
