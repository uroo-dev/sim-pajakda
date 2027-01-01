<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('kode_permission', 100)->unique();
            // Modul pengelompokan permission (mis. SPTPD, BILLING).
            $table->string('modul', 50)->nullable();
            $table->string('nama_permission', 100);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
            $table->index('modul');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
