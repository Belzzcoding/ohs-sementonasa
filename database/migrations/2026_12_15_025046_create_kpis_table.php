<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpis', function (Blueprint $table) {
            $table->id();
            $table->char('periode', 7)->unique();
            $table->json('draf')->nullable();
            $table->json('publikasi')->nullable();
            $table->unsignedInteger('versi')->default(1);
            $table->foreignId('diubah_oleh')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->foreignId('diterbitkan_oleh')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamp('terbit_at')->nullable();
            $table->boolean('terkunci')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpis');
    }
};
