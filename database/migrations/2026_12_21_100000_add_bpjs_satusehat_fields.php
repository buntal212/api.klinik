<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->string('ihs_patient_id', 64)->nullable()->after('medical_record_number');
        });

        Schema::table('patient_visits', function (Blueprint $table): void {
            $table->string('no_sep', 40)->nullable()->after('referral_number');
            $table->string('no_kunjungan_pcare', 40)->nullable()->after('no_sep');
            $table->string('status_pulang_bpjs', 30)->nullable()->after('encounter_status');
        });

        Schema::table('patient_examinations', function (Blueprint $table): void {
            $table->string('kesadaran', 30)->nullable()->after('objective');
            $table->decimal('lingkar_perut', 5, 2)->nullable()->after('kesadaran');
            $table->text('allergies_json')->nullable()->after('lingkar_perut');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->dropColumn('ihs_patient_id');
        });

        Schema::table('patient_visits', function (Blueprint $table): void {
            $table->dropColumn(['no_sep', 'no_kunjungan_pcare', 'status_pulang_bpjs']);
        });

        Schema::table('patient_examinations', function (Blueprint $table): void {
            $table->dropColumn(['kesadaran', 'lingkar_perut', 'allergies_json']);
        });
    }
};
