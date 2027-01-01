<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status_wajib_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wajib_pajak_id')->constrained('wajib_pajaks')->restrictOnDelete();
            $table->foreignId('diubah_oleh')->constrained('users')->restrictOnDelete();
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_baru', 30);
            $table->text('alasan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['wajib_pajak_id', 'created_at'], 'wp_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_wajib_pajaks');
    }
};
