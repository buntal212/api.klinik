<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai_code_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('periode', 6)->unique();
            $table->unsignedInteger('nomor_terakhir')->default(0);
            $table->timestamps();
        });

        Schema::create('pegawais', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_pegawai', 30)->unique();
            $table->string('nip', 50)->nullable()->unique();
            $table->string('nik', 20)->nullable()->unique();
            $table->string('nama');
            $table->string('gelar_depan', 50)->nullable();
            $table->string('gelar_belakang', 50)->nullable();
            $table->string('jenis_kelamin', 1)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('agama', 50)->nullable();
            $table->string('status_pernikahan', 50)->nullable();
            $table->string('foto')->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('alamat')->nullable();
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('kelurahan', 100)->nullable();
            $table->string('kecamatan', 100)->nullable();
            $table->string('kabupaten', 100)->nullable();
            $table->string('provinsi', 100)->nullable();
            $table->string('kode_pos', 10)->nullable();
            $table->foreignId('status_kepegawaian_id')->nullable()->constrained('master_status_kepegawaians')->nullOnDelete();
            $table->foreignId('pendidikan_id')->nullable()->constrained('master_pendidikans')->nullOnDelete();
            $table->date('tanggal_masuk')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'nama']);
        });

        foreach (
            [
                'pegawai_profesi' => 'master_profesis',
                'pegawai_jabatan' => 'master_jabatans',
                'pegawai_unit_kerja' => 'master_unit_kerjas',
            ] as $tableName => $masterTable
        ) {
            Schema::create($tableName, function (Blueprint $table) use ($masterTable): void {
                $foreignKey = $this->foreignKeyFor($masterTable);
                $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
                $table->foreignId($foreignKey)->constrained($masterTable)->restrictOnDelete();
                $table->unique(['pegawai_id', $foreignKey]);
            });
        }

        Schema::create('pegawai_dokumens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->cascadeOnDelete();
            $table->string('jenis_dokumen', 100);
            $table->string('nomor_dokumen', 100)->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->date('tanggal_berakhir')->nullable()->index();
            $table->string('file_dokumen')->nullable();
            $table->string('instansi_penerbit')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['pegawai_id', 'jenis_dokumen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai_dokumens');
        Schema::dropIfExists('pegawai_unit_kerja');
        Schema::dropIfExists('pegawai_jabatan');
        Schema::dropIfExists('pegawai_profesi');
        Schema::dropIfExists('pegawais');
        Schema::dropIfExists('pegawai_code_sequences');
    }

    private function foreignKeyFor(string $masterTable): string
    {
        return match ($masterTable) {
            'master_profesis' => 'profesi_id',
            'master_jabatans' => 'jabatan_id',
            'master_unit_kerjas' => 'unit_kerja_id',
        };
    }
};
