<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-13 — atribut pembanding vendor: spesifikasi layanan dan garansi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->text('spesifikasi_layanan')->nullable()->after('kisaran_harga');
            $table->string('garansi', 255)->nullable()->after('spesifikasi_layanan');
        });
    }

    public function down(): void
    {
        Schema::table('vendor', function (Blueprint $table) {
            $table->dropColumn(['spesifikasi_layanan', 'garansi']);
        });
    }
};
