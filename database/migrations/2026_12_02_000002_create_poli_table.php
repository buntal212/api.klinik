<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poli_code_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_key', 20)->unique();
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();
        });

        Schema::create('poli', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_poli', 20)->unique();
            $table->string('nama_poli', 100);
            $table->string('kode_bpjs', 20)->nullable();
            $table->string('kode_satu_sehat', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'nama_poli']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poli');
        Schema::dropIfExists('poli_code_sequences');
    }
};
