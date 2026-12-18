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
        Schema::create('temuan_sot', function (Blueprint $table) {
            $table->id();
            $table->char('periode', 7);
            $table->foreign('periode')->references('periode')->on('sot_bulanan')->cascadeOnDelete();
            $table->char('sidik', 64);
            $table->unsignedInteger('baris');
            $table->date('tanggal');
            $table->string('dokumen');
            $table->string('departemen');
            $table->string('workgroup');
            $table->string('lokasi');
            $table->text('bahaya')->nullable();
            $table->boolean('selesai')->default(false);
            $table->foreignId('diubah_oleh')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->dateTime('diubah_utc')->nullable();
            $table->index(['periode', 'selesai']);
            $table->index(['periode', 'sidik']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('temuan_sot');
    }
};
