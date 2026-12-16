<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur pendaftaran pasien dengan 2 tabel utama.
 *
 * patients        : data induk pasien (identitas + demografi terkini)
 * patient_visits  : transaksi kunjungan + snapshot identitas/demografi pasien
 *
 * Snapshot pada patient_visits diisi dari data yang diisi petugas saat
 * pendaftaran, sehingga tidak berubah ketika data induk pasien diperbarui.
 * Umur disimpan sebagai hasil hitung kalender (tahun, bulan, hari):
 * patients.age_* = umur terkini, patient_visits.age_* = umur saat kunjungan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_code_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('sequence_key', 30)->unique();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('patients', function (Blueprint $table): void {
            $table->id();
            $table->string('medical_record_number', 30)->unique();
            $table->string('nik', 16)->nullable()->unique();
            $table->string('name');
            $table->string('gender', 10);
            $table->date('birth_date');

            // Umur terkini di data induk, dihitung dari tanggal lahir saat
            // pasien disimpan. Umur saat kunjungan disimpan di patient_visits.
            $table->unsignedSmallInteger('age_years')->default(0);
            $table->unsignedTinyInteger('age_months')->default(0);
            $table->unsignedTinyInteger('age_days')->default(0);

            $table->string('birth_place', 150)->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('deceased_boolean')->default(false);
            $table->dateTime('deceased_date_time')->nullable();
            $table->string('marital_status', 20)->nullable();
            $table->string('citizenship', 30)->nullable();
            $table->string('ihs_number', 40)->nullable()->unique();

            // Demografi terkini. Nilai yang bersifat pribadi disimpan terenkripsi
            // oleh model, jadi kolomnya memakai tipe teks.
            $table->text('phone')->nullable();
            $table->text('email')->nullable();
            $table->text('address')->nullable();
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('province_id', 2)->nullable();
            $table->string('regency_id', 5)->nullable();
            $table->string('district_id', 8)->nullable();
            $table->string('village_id', 13)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('religion', 50)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('education', 100)->nullable();
            $table->text('responsible_person')->nullable();
            $table->string('responsible_person_relation', 50)->nullable();
            $table->text('responsible_person_phone')->nullable();

            $table->timestamps();
            $table->softDeletes();
            $table->index(['name', 'birth_date']);
            $table->index(['name', 'nik']);
            $table->foreign('province_id')->references('kode')->on('provinsi')->nullOnDelete();
            $table->foreign('regency_id')->references('kode')->on('kabupaten')->nullOnDelete();
            $table->foreign('district_id')->references('kode')->on('kecamatan')->nullOnDelete();
            $table->foreign('village_id')->references('kode')->on('kelurahan')->nullOnDelete();
        });

        Schema::create('patient_visit_code_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('visit_date', 8)->unique();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('patient_visits', function (Blueprint $table): void {
            $table->id();
            $table->string('visit_number', 30)->unique();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->date('visit_date');
            $table->time('registration_time');
            $table->dateTime('encounter_start');
            $table->dateTime('encounter_end')->nullable();
            $table->string('visit_type', 30);
            $table->string('visit_method', 30);
            $table->foreignId('poli_id')->constrained('poli')->restrictOnDelete();
            $table->foreignId('practitioner_id')->constrained('pegawais')->restrictOnDelete();
            $table->foreignId('sistem_bayar_id')->constrained('sistem_bayar')->restrictOnDelete();
            $table->string('insurance_type', 30);
            $table->text('insurance_number')->nullable();
            $table->text('referral_number')->nullable();
            $table->text('chief_complaint')->nullable();
            $table->string('registration_status', 20)->default('registered');
            $table->string('encounter_status', 20)->default('planned');
            $table->string('satusehat_encounter_id', 100)->nullable()->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

            // Snapshot identitas dan demografi saat kunjungan dibuat.
            $table->string('patient_name')->nullable();
            $table->text('patient_nik')->nullable();
            $table->string('patient_gender', 10)->nullable();
            $table->date('patient_birth_date')->nullable();
            $table->string('patient_birth_place', 150)->nullable();
            $table->unsignedSmallInteger('age_years')->default(0);
            $table->unsignedTinyInteger('age_months')->default(0);
            $table->unsignedTinyInteger('age_days')->default(0);
            $table->text('patient_phone')->nullable();
            $table->text('patient_email')->nullable();
            $table->text('patient_address')->nullable();
            $table->string('patient_rt', 5)->nullable();
            $table->string('patient_rw', 5)->nullable();
            $table->string('patient_province_id', 2)->nullable();
            $table->string('patient_regency_id', 5)->nullable();
            $table->string('patient_district_id', 8)->nullable();
            $table->string('patient_village_id', 13)->nullable();
            $table->string('patient_postal_code', 10)->nullable();
            $table->text('patient_religion')->nullable();
            $table->text('patient_occupation')->nullable();
            $table->text('patient_education')->nullable();
            $table->string('patient_marital_status', 20)->nullable();
            $table->string('patient_citizenship', 30)->nullable();
            $table->text('patient_responsible_person')->nullable();
            $table->string('patient_responsible_person_relation', 50)->nullable();
            $table->text('patient_responsible_person_phone')->nullable();

            $table->timestamps();
            $table->index(['patient_id', 'visit_date']);
            $table->index(['visit_date', 'registration_status']);
        });

        Schema::create('patient_identity_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            // Payload audit disimpan terenkripsi, jadi kolomnya bertipe teks.
            $table->text('changes');
            $table->timestamp('changed_at');
            $table->timestamps();
            $table->index(['patient_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        foreach ([
            'patient_identity_audits',
            'patient_visits',
            'patient_visit_code_sequences',
            'patients',
            'patient_code_sequences',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
