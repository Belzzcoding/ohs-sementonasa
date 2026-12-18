<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sot_bulanan', function (Blueprint $table) {
            $table->char('periode', 7)->primary();
            $table->unsignedInteger('aktual');
            $table->unsignedInteger('aman');
            $table->unsignedInteger('tidak_aman');
            $table->json('rincian');
            $table->unsignedInteger('versi');
            $table->json('target_departemen')->nullable();
            $table->unsignedInteger('target_perusahaan')->nullable();
            $table->foreignId('diimpor_oleh')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamp('diimpor_pada');
            $table->boolean('terkunci')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sot_bulanan');
    }
};
