<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-15 — laporan pengguna atas profil vendor, portofolio, atau ulasan yang mencurigakan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $table) {
            $table->id('id_laporan');
            $table->foreignId('id_pelapor')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->foreignId('id_vendor')->constrained('vendor', 'id_vendor')->cascadeOnDelete();
            $table->enum('jenis_target', ['profil', 'portofolio', 'ulasan']);
            $table->unsignedBigInteger('id_target');
            $table->string('alasan', 60);
            $table->text('deskripsi')->nullable();
            $table->string('bukti_path')->nullable();
            $table->enum('status', ['baru', 'diproses', 'selesai'])->default('baru');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('id_admin')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamps();
            $table->index(['jenis_target', 'id_target']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};
