<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impor_karyawan', function (Blueprint $table) {
            $table->char('periode', 7)->primary();
            $table->unsignedInteger('versi');
            $table->unsignedInteger('jumlah');
            $table->foreignId('diimpor_oleh')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamp('diimpor_pada');
            $table->boolean('terkunci')->default(false);
        });

        Schema::create('karyawan', function (Blueprint $table) {
            $table->id();
            $table->char('periode', 7);
            $table->string('pers_no', 40);
            $table->string('nama');
            $table->string('jabatan');
            $table->string('departemen', 180);
            $table->date('tanggal_pensiun')->nullable();
            $table->unique(['periode', 'pers_no']);
            $table->index(['periode', 'departemen']);
            $table->foreign('periode')->references('periode')->on('impor_karyawan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan');
        Schema::dropIfExists('impor_karyawan');
    }
};
