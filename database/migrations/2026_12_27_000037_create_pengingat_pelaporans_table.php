<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengingat_pelaporans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wajib_pajak_id')->constrained('wajib_pajaks')->restrictOnDelete();
            $table->foreignId('objek_pajak_id')->constrained('objek_pajaks')->restrictOnDelete();
            $table->foreignId('periode_pajak_id')->constrained('periode_pajaks')->restrictOnDelete();
            $table->foreignId('dikirim_oleh')->constrained('users')->restrictOnDelete();
            $table->string('nomor_hp', 20);
            $table->text('pesan');
            $table->string('status', 30)->default('BELUM_DIHUBUNGI');
            $table->timestamp('tanggal_dihubungi')->nullable();
            $table->timestamps();
            $table->unique(['objek_pajak_id', 'periode_pajak_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingat_pelaporans');
    }
};
