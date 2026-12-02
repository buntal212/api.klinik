<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provinsi', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->string('kode', 2)->primary();
            $table->string('nama', 150)->index();
        });

        Schema::create('kabupaten', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->string('kode', 5)->primary();
            $table->string('provinsi_kode', 2);
            $table->string('nama', 150)->index();

            $table->index(['provinsi_kode', 'nama']);
            $table->foreign('provinsi_kode')
                ->references('kode')
                ->on('provinsi')
                ->restrictOnDelete();
        });

        Schema::create('kecamatan', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->string('kode', 8)->primary();
            $table->string('kabupaten_kode', 5);
            $table->string('nama', 150)->index();

            $table->index(['kabupaten_kode', 'nama']);
            $table->foreign('kabupaten_kode')
                ->references('kode')
                ->on('kabupaten')
                ->restrictOnDelete();
        });

        Schema::create('kelurahan', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->string('kode', 13)->primary();
            $table->string('kecamatan_kode', 8);
            $table->string('nama', 150)->index();

            $table->index(['kecamatan_kode', 'nama']);
            $table->foreign('kecamatan_kode')
                ->references('kode')
                ->on('kecamatan')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelurahan');
        Schema::dropIfExists('kecamatan');
        Schema::dropIfExists('kabupaten');
        Schema::dropIfExists('provinsi');
    }
};
