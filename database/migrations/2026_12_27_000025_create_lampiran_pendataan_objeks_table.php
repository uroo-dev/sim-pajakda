<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lampiran_pendataan_objeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendataan_objek_id')->constrained('pendataan_objeks')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('jenis_lampiran', 50);
            $table->string('nama_file', 255);
            $table->string('path_file', 500);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('ukuran_file')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran_pendataan_objeks');
    }
};
