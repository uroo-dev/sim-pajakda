<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->string('kode_periode', 7); // YYYY atau YYYY-MM
            $table->decimal('target', 18, 2);
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['jenis_pajak_id', 'kode_periode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_pajaks');
    }
};
