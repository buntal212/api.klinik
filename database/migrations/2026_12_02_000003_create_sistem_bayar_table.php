<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sistem_bayar_code_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_key', 30)->unique();
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();
        });

        Schema::create('sistem_bayar', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_sistem_bayar', 20)->unique();
            $table->string('nama_sistem_bayar', 100);
            $table->string('jenis', 30)->index();
            $table->string('kode_bpjs', 20)->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'nama_sistem_bayar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sistem_bayar');
        Schema::dropIfExists('sistem_bayar_code_sequences');
    }
};
