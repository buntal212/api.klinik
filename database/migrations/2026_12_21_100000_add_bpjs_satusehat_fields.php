<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawais', function (Blueprint $table): void {
            $table->string('ihs_number', 64)->nullable()->after('nik');
            $table->string('sip', 100)->nullable()->after('ihs_number');
        });

        $hasNoSep = Schema::hasColumn('patient_visits', 'no_sep');
        $hasNoKunjunganPcare = Schema::hasColumn('patient_visits', 'no_kunjungan_pcare');

        Schema::table('patient_visits', function (Blueprint $table) use ($hasNoSep, $hasNoKunjunganPcare): void {
            if (! $hasNoSep) {
                $table->string('no_sep', 40)->nullable()->after('referral_number');
            }
            if (! $hasNoKunjunganPcare) {
                $table->string('no_kunjungan_pcare', 40)->nullable()->after('no_sep');
            }
            $table->string('status_pulang', 30)->nullable()->after('encounter_status');
            $table->string('kd_status_pulang_bpjs', 20)->nullable()->after('status_pulang');
            $table->date('tgl_kontrol_ulang')->nullable()->after('kd_status_pulang_bpjs');
            $table->string('faskes_rujukan', 150)->nullable()->after('tgl_kontrol_ulang');
            $table->string('poli_rujukan', 100)->nullable()->after('faskes_rujukan');
            $table->text('catatan_tindak_lanjut')->nullable()->after('poli_rujukan');
        });

        Schema::table('visit_examinations', function (Blueprint $table): void {
            $table->text('riwayat_penyakit_sekarang')->nullable()->after('subjective');
            $table->text('riwayat_penyakit_dahulu')->nullable()->after('riwayat_penyakit_sekarang');
            $table->text('riwayat_penyakit_keluarga')->nullable()->after('riwayat_penyakit_dahulu');
            $table->text('riwayat_pengobatan')->nullable()->after('riwayat_penyakit_keluarga');
            $table->unsignedSmallInteger('lama_sakit_hari')->nullable()->after('riwayat_pengobatan');
            $table->longText('allergies_json')->nullable()->after('lama_sakit_hari');
            $table->string('kesadaran', 30)->nullable()->after('objective');
            $table->string('kd_sadar_bpjs', 10)->nullable()->after('kesadaran');
            $table->decimal('lingkar_perut', 5, 2)->nullable()->after('kd_sadar_bpjs');
            $table->decimal('imt', 5, 2)->nullable()->after('lingkar_perut');
            $table->longText('pemeriksaan_fisik_json')->nullable()->after('imt');
            $table->string('prognosa', 50)->nullable()->after('assessment');
            $table->text('edukasi')->nullable()->after('plan');
        });

        Schema::table('visit_diagnoses', function (Blueprint $table): void {
            $table->string('status_kasus', 20)->nullable()->default('baru')->after('jenis');
            $table->string('satusehat_condition_id', 100)->nullable()->after('catatan');
        });

        Schema::table('visit_procedures', function (Blueprint $table): void {
            $table->string('satusehat_procedure_id', 100)->nullable()->after('catatan');
        });

        Schema::table('visit_prescriptions', function (Blueprint $table): void {
            $table->string('jenis_resep', 20)->default('non_racikan')->after('obat_id');
            $table->string('dosis', 100)->nullable()->after('jenis_resep');
            $table->string('frekuensi', 100)->nullable()->after('dosis');
            $table->unsignedSmallInteger('durasi_hari')->nullable()->after('frekuensi');
            $table->string('rute_pemberian', 50)->nullable()->after('durasi_hari');
            $table->string('satusehat_medreq_id', 100)->nullable()->after('harga');
        });

        Schema::create('visit_lab_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_visit_id')->constrained('patient_visits')->cascadeOnDelete();
            $table->string('jenis', 20)->default('lab');
            $table->string('nama_pemeriksaan', 150);
            $table->string('kode_loinc', 40)->nullable();
            $table->string('prioritas', 20)->default('routine');
            $table->text('catatan_klinis')->nullable();
            $table->string('status', 20)->default('ordered');
            $table->text('hasil')->nullable();
            $table->string('nilai_rujukan', 150)->nullable();
            $table->string('satuan_hasil', 50)->nullable();
            $table->string('satusehat_service_request_id', 100)->nullable();
            $table->string('satusehat_diagnostic_report_id', 100)->nullable();
            $table->foreignId('ordered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ordered_at')->nullable();
            $table->timestamp('resulted_at')->nullable();
            $table->timestamps();

            $table->index(['patient_visit_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_lab_orders');

        Schema::table('visit_prescriptions', function (Blueprint $table): void {
            $table->dropColumn([
                'jenis_resep',
                'dosis',
                'frekuensi',
                'durasi_hari',
                'rute_pemberian',
                'satusehat_medreq_id',
            ]);
        });

        Schema::table('visit_procedures', function (Blueprint $table): void {
            $table->dropColumn('satusehat_procedure_id');
        });

        Schema::table('visit_diagnoses', function (Blueprint $table): void {
            $table->dropColumn([
                'status_kasus',
                'satusehat_condition_id',
            ]);
        });

        Schema::table('visit_examinations', function (Blueprint $table): void {
            $table->dropColumn([
                'riwayat_penyakit_sekarang',
                'riwayat_penyakit_dahulu',
                'riwayat_penyakit_keluarga',
                'riwayat_pengobatan',
                'lama_sakit_hari',
                'allergies_json',
                'kesadaran',
                'kd_sadar_bpjs',
                'lingkar_perut',
                'imt',
                'pemeriksaan_fisik_json',
                'prognosa',
                'edukasi',
            ]);
        });

        Schema::table('patient_visits', function (Blueprint $table): void {
            $table->dropColumn([
                'no_sep',
                'no_kunjungan_pcare',
                'status_pulang',
                'kd_status_pulang_bpjs',
                'tgl_kontrol_ulang',
                'faskes_rujukan',
                'poli_rujukan',
                'catatan_tindak_lanjut',
            ]);
        });

        Schema::table('pegawais', function (Blueprint $table): void {
            $table->dropColumn([
                'ihs_number',
                'sip',
            ]);
        });
    }
};
