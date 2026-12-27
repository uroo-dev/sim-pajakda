<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_pajaks', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pajak', 30)->unique();
            $table->string('nama_pajak', 150);
            $table->string('metode_penetapan', 20); // SELF / OFFICIAL
            $table->text('dasar_pengenaan')->nullable();
            $table->string('periode', 20); // BULANAN / TAHUNAN / INSIDENTAL
            $table->boolean('status')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['metode_penetapan', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_pajaks');
    }
};
