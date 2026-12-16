<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aktivitas', function (Blueprint $table) {
            $table->id();
            $table->dateTime('waktu_utc');
            // Identitas historis tetap terbaca walaupun akun diarsipkan atau dihapus.
            $table->unsignedBigInteger('pelaku_id');
            $table->string('username');
            $table->string('peran');
            $table->string('modul', 24);
            $table->string('aksi', 24);
            $table->string('objek');
            $table->string('ringkasan', 500);
            $table->index(['waktu_utc', 'id']);
            $table->index(['modul', 'waktu_utc']);
            $table->index(['pelaku_id', 'waktu_utc']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktivitas');
    }
};
