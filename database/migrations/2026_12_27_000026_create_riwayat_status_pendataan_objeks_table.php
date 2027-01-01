<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_status_pendataan_objeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendataan_objek_id')->constrained('pendataan_objeks')->restrictOnDelete();
            $table->foreignId('diubah_oleh')->constrained('users')->restrictOnDelete();
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_baru', 30);
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['pendataan_objek_id', 'created_at'], 'po_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_pendataan_objeks');
    }
};
