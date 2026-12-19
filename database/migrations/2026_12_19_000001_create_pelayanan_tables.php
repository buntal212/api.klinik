<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_examinations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_visit_id')->unique()->constrained('patient_visits')->cascadeOnDelete();
            $table->json('vital_signs')->nullable();
            $table->text('subjective')->nullable();
            $table->text('objective')->nullable();
            $table->text('assessment')->nullable();
            $table->text('plan')->nullable();
            $table->foreignId('examined_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('examined_at')->nullable();
            $table->timestamps();
        });

        Schema::create('visit_diagnoses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_visit_id')->constrained('patient_visits')->cascadeOnDelete();
            $table->foreignId('diagnosa_id')->constrained('diagnosa')->restrictOnDelete();
            $table->string('jenis', 20)->default('primer'); // primer | sekunder
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index(['patient_visit_id', 'jenis']);
        });

        Schema::create('visit_procedures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_visit_id')->constrained('patient_visits')->cascadeOnDelete();
            $table->foreignId('tindakan_id')->constrained('tindakan')->restrictOnDelete();
            $table->foreignId('tarif_id')->nullable()->constrained('tarif')->nullOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->decimal('harga', 15, 2)->default(0);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('visit_prescriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_visit_id')->constrained('patient_visits')->cascadeOnDelete();
            $table->foreignId('obat_id')->constrained('obat')->restrictOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('aturan_pakai', 150);
            $table->string('catatan', 255)->nullable();
            $table->decimal('harga', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_prescriptions');
        Schema::dropIfExists('visit_procedures');
        Schema::dropIfExists('visit_diagnoses');
        Schema::dropIfExists('visit_examinations');
    }
};
