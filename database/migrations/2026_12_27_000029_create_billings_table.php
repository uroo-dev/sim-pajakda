<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wajib_pajak_id')->constrained('wajib_pajaks')->restrictOnDelete();
            $table->foreignId('objek_pajak_id')->constrained('objek_pajaks')->restrictOnDelete();
            $table->foreignId('sptpd_id')->nullable()->unique()->constrained('sptpds')->restrictOnDelete();
            $table->foreignId('ketetapan_pajak_id')->nullable()->unique()->constrained('ketetapan_pajaks')->restrictOnDelete();
            $table->foreignId('stpd_id')->nullable()->unique()->constrained('stpds')->restrictOnDelete();
            $table->string('kode_billing', 30)->unique();
            $table->decimal('jumlah_pokok', 18, 2);
            $table->decimal('jumlah_denda', 18, 2)->default(0);
            $table->decimal('jumlah_total', 18, 2);
            $table->timestamp('tanggal_terbit');
            $table->date('tanggal_jatuh_tempo');
            $table->timestamp('masa_berlaku')->nullable();
            $table->string('status', 30)->default('BELUM_BAYAR'); // BELUM_BAYAR / LUNAS / DIBATALKAN
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['wajib_pajak_id', 'status']);
            $table->index(['objek_pajak_id', 'status']);
            $table->index('tanggal_jatuh_tempo');
        });

        // Satu dokumen billing hanya boleh mempunyai tepat satu sumber.

        // FK stpds.billing_asal_id -> billings.id dipasang di sini (bukan di migrasi
        // stpds) karena tabel stpds dibuat lebih dahulu daripada billings, sehingga
        // FK ini menghindari ketergantungan melingkar antar kedua migrasi.
        //
        // Catatan SQLite: menambah FK lewat Schema::table() menyebabkan tabel di-rebuild
        // dan trigger CHECK yang menempel pada stpds ikut terhapus. Trigger tersebut
        // disimpan dulu lalu dipasang kembali setelah rebuild.
        $sqliteTriggers = $this->sqliteTriggers('stpds');

        Schema::table('stpds', function (Blueprint $table) {
            $table->foreign('billing_asal_id')->references('id')->on('billings')->restrictOnDelete();
        });

        $this->restoreSqliteTriggers($sqliteTriggers);
    }

    public function down(): void
    {
        $sqliteTriggers = $this->sqliteTriggers('stpds');

        Schema::table('stpds', function (Blueprint $table) {
            $table->dropForeign(['billing_asal_id']);
        });

        $this->restoreSqliteTriggers($sqliteTriggers);

    }

    /**
     * Ambil daftar trigger SQLite pada sebuah tabel sebelum tabel di-rebuild.
     *
     * @return array<int, object> Kosong untuk driver selain SQLite.
     */
    private function sqliteTriggers(string $table): array
    {
        if (DB::getDriverName() !== 'sqlite') {
            return [];
        }

        return DB::select(
            "SELECT name, sql FROM sqlite_master WHERE type = 'trigger' AND tbl_name = ?",
            [$table],
        );
    }

    /**
     * Pasang kembali trigger SQLite yang tersimpan setelah tabel di-rebuild.
     *
     * @param  array<int, object>  $triggers
     */
    private function restoreSqliteTriggers(array $triggers): void
    {
        foreach ($triggers as $trigger) {
            DB::statement($trigger->sql);
        }
    }
};
