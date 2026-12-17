<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tindakan', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama_en', 255);
            $table->string('nama_id', 255);
            $table->string('kategori', 150)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'kode']);
            $table->index('nama_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tindakan');
    }
};
