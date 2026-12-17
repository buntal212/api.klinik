<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_code_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_key', 30)->unique();
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();
        });

        Schema::create('tarif', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('kode_tarif', 20)->unique();
            $table->string('nama_tarif', 150);
            $table->string('jenis', 30)->index();
            $table->foreignId('tindakan_id')->nullable()->constrained('tindakan')->nullOnDelete();
            $table->decimal('harga', 14, 2);
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'nama_tarif']);
            $table->index(['jenis', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif');
        Schema::dropIfExists('tarif_code_sequences');
    }
};
