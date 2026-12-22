<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('agenda', function (Blueprint $table) {
            $table->id('id_agenda');
            $table->string('judul', 200);
            $table->string('jenis_kegiatan', 100);
            $table->text('deskripsi')->nullable();
            $table->dateTime('mulai_pada');
            $table->dateTime('selesai_pada');
            $table->string('lokasi', 255);
            $table->string('status', 20)->default('terjadwal');
            $table->text('alasan_pembatalan')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable()->index();
            $table->timestamps();

            $table->index(['status', 'mulai_pada']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agenda');
    }
};
