<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-14 — rating (1-5) dan komentar pelanggan untuk vendor; satu pelanggan satu ulasan per vendor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ulasan', function (Blueprint $table) {
            $table->id('id_ulasan');
            $table->foreignId('id_vendor')->constrained('vendor', 'id_vendor')->cascadeOnDelete();
            $table->foreignId('id_pelanggan')->constrained('pelanggan', 'id_pelanggan')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('komentar');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['id_vendor', 'id_pelanggan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan');
    }
};
