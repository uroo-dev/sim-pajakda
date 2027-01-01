<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_user', 150)->nullable(); // snapshot nama pelaku
            $table->string('aktivitas', 100);
            $table->string('nama_tabel', 100)->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->jsonb('data_sebelum')->nullable();
            $table->jsonb('data_sesudah')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['nama_tabel', 'record_id'], 'audit_table_record_idx');
            $table->index(['user_id', 'created_at']);
            $table->index('aktivitas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
