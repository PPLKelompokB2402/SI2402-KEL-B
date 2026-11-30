<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * US-12 — kalender ketersediaan vendor (ditandai manual: tersedia / penuh).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kalender_ketersediaan', function (Blueprint $table) {
            $table->id('id_kalender');
            $table->foreignId('id_vendor')->constrained('vendor', 'id_vendor')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('status', ['tersedia', 'penuh']);
            $table->timestamp('updated_at')->useCurrent();
            $table->unique(['id_vendor', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kalender_ketersediaan');
    }
};
