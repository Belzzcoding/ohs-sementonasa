<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_ohs', function (Blueprint $table) {
            // UUID publik ini tidak dapat dipakai sebagai cookie login.
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->unsignedInteger('versi');
            $table->string('perangkat', 80);
            $table->ipAddress('ip')->nullable();
            $table->unsignedBigInteger('mulai');
            $table->unsignedBigInteger('terakhir');
            $table->unsignedBigInteger('akhir')->index();
            $table->index(['user_id', 'versi', 'akhir']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_ohs');
    }
};
