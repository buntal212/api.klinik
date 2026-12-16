<?php

use App\Support\AgeCalculator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom umur terkini ke data induk pasien.
 *
 * Tabel patients dibuat oleh migration sebelumnya sudah terpasang di
 * database, jadi kolom umur ditambahkan lewat migration terpisah.
 * Umur di data induk dihitung dari tanggal lahir sampai hari ini.
 * Umur saat kunjungan tetap disimpan sebagai snapshot di patient_visits.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('patients', 'age_years')) {
            return;
        }

        Schema::table('patients', function (Blueprint $table): void {
            $table->unsignedSmallInteger('age_years')->default(0)->after('birth_date');
            $table->unsignedTinyInteger('age_months')->default(0)->after('age_years');
            $table->unsignedTinyInteger('age_days')->default(0)->after('age_months');
        });

        // Isi umur untuk pasien yang sudah ada. Tanpa soft delete filter
        // supaya pasien yang dihapus pun tetap konsisten.
        DB::table('patients')
            ->select(['id', 'birth_date'])
            ->orderBy('id')
            ->chunk(200, function ($patients): void {
                foreach ($patients as $patient) {
                    $age = AgeCalculator::current($patient->birth_date);

                    if ($age === null) {
                        continue;
                    }

                    DB::table('patients')->where('id', $patient->id)->update([
                        'age_years' => $age['years'],
                        'age_months' => $age['months'],
                        'age_days' => $age['days'],
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->dropColumn(['age_years', 'age_months', 'age_days']);
        });
    }
};
