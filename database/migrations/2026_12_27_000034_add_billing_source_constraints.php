<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, array{table: string, condition: string, message: string}>
     */
    private array $checks = [
        'billings_exactly_one_source' => [
            'table' => 'billings',
            'condition' => "(CASE WHEN sptpd_id IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN ketetapan_pajak_id IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN stpd_id IS NOT NULL THEN 1 ELSE 0 END) = 1",
            'message' => 'Billing harus memiliki tepat satu sumber dokumen.',
        ],
        'ketetapan_exactly_one_source' => [
            'table' => 'ketetapan_pajaks',
            'condition' => "(CASE WHEN pendataan_objek_id IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN pemeriksaan_sptpd_id IS NOT NULL THEN 1 ELSE 0 END) = 1",
            'message' => 'Ketetapan harus memiliki tepat satu sumber.',
        ],
        'ketetapan_source_matches_type' => [
            'table' => 'ketetapan_pajaks',
            'condition' => "((jenis_ketetapan = 'SKPD' AND pendataan_objek_id IS NOT NULL) OR (jenis_ketetapan = 'SKPD_KURANG_BAYAR' AND pemeriksaan_sptpd_id IS NOT NULL))",
            'message' => 'Sumber ketetapan tidak sesuai dengan jenis ketetapan.',
        ],
        'stpd_exactly_one_source' => [
            'table' => 'stpds',
            'condition' => "(CASE WHEN pemeriksaan_sptpd_id IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN ketetapan_pajak_id IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN billing_asal_id IS NOT NULL THEN 1 ELSE 0 END) = 1",
            'message' => 'STPD harus memiliki tepat satu sumber.',
        ],
        'pembatalan_exactly_one_target' => [
            'table' => 'pengajuan_pembatalans',
            'condition' => "(CASE WHEN billing_id IS NOT NULL THEN 1 ELSE 0 END + CASE WHEN pembayaran_id IS NOT NULL THEN 1 ELSE 0 END) = 1",
            'message' => 'Pengajuan pembatalan harus menargetkan tepat satu objek.',
        ],
        'sptpds_amounts_nonnegative' => [
            'table' => 'sptpds',
            'condition' => 'dasar_pengenaan >= 0 AND tarif_snapshot >= 0 AND pajak_terutang >= 0',
            'message' => 'Nominal SPTPD tidak boleh negatif.',
        ],
        'ketetapan_amounts_nonnegative' => [
            'table' => 'ketetapan_pajaks',
            'condition' => 'dasar_pengenaan >= 0 AND tarif_snapshot >= 0 AND pajak_pokok >= 0 AND total_ketetapan >= 0',
            'message' => 'Nominal ketetapan tidak boleh negatif.',
        ],
        'stpd_amounts_nonnegative' => [
            'table' => 'stpds',
            'condition' => 'jumlah_kekurangan >= 0 AND jumlah_denda >= 0 AND total_tagihan >= 0',
            'message' => 'Nominal STPD tidak boleh negatif.',
        ],
        'billing_amounts_consistent' => [
            'table' => 'billings',
            'condition' => 'jumlah_pokok >= 0 AND jumlah_denda >= 0 AND jumlah_total = jumlah_pokok + jumlah_denda',
            'message' => 'Nominal billing tidak konsisten.',
        ],
        'pembayaran_amount_positive' => [
            'table' => 'pembayarans',
            'condition' => 'jumlah_bayar > 0',
            'message' => 'Jumlah pembayaran harus lebih dari nol.',
        ],
        'tarif_date_range_valid' => [
            'table' => 'tarif_pajaks',
            'condition' => 'tanggal_akhir IS NULL OR tanggal_akhir >= tanggal_mulai',
            'message' => 'Rentang tanggal tarif tidak valid.',
        ],
        'denda_date_range_valid' => [
            'table' => 'aturan_dendas',
            'condition' => 'tanggal_akhir IS NULL OR tanggal_akhir >= tanggal_mulai',
            'message' => 'Rentang tanggal denda tidak valid.',
        ],
        'jatuh_tempo_date_range_valid' => [
            'table' => 'aturan_jatuh_tempos',
            'condition' => 'tanggal_akhir IS NULL OR tanggal_akhir >= tanggal_mulai',
            'message' => 'Rentang tanggal jatuh tempo tidak valid.',
        ],
        'periode_date_range_valid' => [
            'table' => 'periode_pajaks',
            'condition' => 'tanggal_akhir >= tanggal_mulai',
            'message' => 'Rentang tanggal periode tidak valid.',
        ],
    ];

    public function up(): void
    {
        Schema::table('stpds', function (Blueprint $table) {
            $table->foreign('billing_asal_id')->references('id')->on('billings')->restrictOnDelete();
        });

        match (DB::getDriverName()) {
            'pgsql' => $this->createPostgresConstraints(),
            'mysql' => $this->createMysqlConstraints(),
            default => $this->createSqliteConstraints(),
        };
    }

    public function down(): void
    {
        match (DB::getDriverName()) {
            'pgsql' => $this->dropPostgresConstraints(),
            'mysql' => $this->dropMysqlConstraints(),
            default => $this->dropSqliteConstraints(),
        };

        Schema::table('stpds', function (Blueprint $table) {
            $table->dropForeign(['billing_asal_id']);
        });
    }

    private function createPostgresConstraints(): void
    {
        // PostgreSQL: pastikan satu dokumen billing hanya mempunyai satu sumber.
        DB::statement("ALTER TABLE billings ADD CONSTRAINT billings_exactly_one_source CHECK (num_nonnulls(sptpd_id, ketetapan_pajak_id, stpd_id) = 1)");

        // Ketetapan harus berasal dari pendataan OFFICIAL atau pemeriksaan SPTPD SELF.
        DB::statement("ALTER TABLE ketetapan_pajaks ADD CONSTRAINT ketetapan_exactly_one_source CHECK (num_nonnulls(pendataan_objek_id, pemeriksaan_sptpd_id) = 1)");
        DB::statement("ALTER TABLE ketetapan_pajaks ADD CONSTRAINT ketetapan_source_matches_type CHECK ((jenis_ketetapan = 'SKPD' AND pendataan_objek_id IS NOT NULL) OR (jenis_ketetapan = 'SKPD_KURANG_BAYAR' AND pemeriksaan_sptpd_id IS NOT NULL))");

        // STPD harus mempunyai tepat satu sumber penerbitan.
        DB::statement("ALTER TABLE stpds ADD CONSTRAINT stpd_exactly_one_source CHECK (num_nonnulls(pemeriksaan_sptpd_id, ketetapan_pajak_id, billing_asal_id) = 1)");

        // Pengajuan pembatalan hanya boleh menargetkan satu objek.
        DB::statement("ALTER TABLE pengajuan_pembatalans ADD CONSTRAINT pembatalan_exactly_one_target CHECK (num_nonnulls(billing_id, pembayaran_id) = 1)");

        // Satu SPTPD original/nihil aktif per OP dan periode.
        DB::statement("CREATE UNIQUE INDEX sptpds_one_original_per_object_period ON sptpds (objek_pajak_id, periode_pajak_id) WHERE jenis_laporan IN ('NORMAL', 'NIHIL') AND status <> 'DIBATALKAN'");

        // Satu pembayaran berhasil aktif per billing. Pembayaran void dapat dicatat sebagai histori.
        DB::statement("CREATE UNIQUE INDEX pembayarans_one_success_per_billing ON pembayarans (billing_id) WHERE status = 'BERHASIL'");

        // Validasi nominal dasar agar angka negatif tidak masuk ke dokumen resmi.
        DB::statement("ALTER TABLE sptpds ADD CONSTRAINT sptpds_amounts_nonnegative CHECK (dasar_pengenaan >= 0 AND tarif_snapshot >= 0 AND pajak_terutang >= 0)");
        DB::statement("ALTER TABLE ketetapan_pajaks ADD CONSTRAINT ketetapan_amounts_nonnegative CHECK (dasar_pengenaan >= 0 AND tarif_snapshot >= 0 AND pajak_pokok >= 0 AND total_ketetapan >= 0)");
        DB::statement("ALTER TABLE stpds ADD CONSTRAINT stpd_amounts_nonnegative CHECK (jumlah_kekurangan >= 0 AND jumlah_denda >= 0 AND total_tagihan >= 0)");
        DB::statement("ALTER TABLE billings ADD CONSTRAINT billing_amounts_consistent CHECK (jumlah_pokok >= 0 AND jumlah_denda >= 0 AND jumlah_total = jumlah_pokok + jumlah_denda)");
        DB::statement("ALTER TABLE pembayarans ADD CONSTRAINT pembayaran_amount_positive CHECK (jumlah_bayar > 0)");
        DB::statement("ALTER TABLE tarif_pajaks ADD CONSTRAINT tarif_date_range_valid CHECK (tanggal_akhir IS NULL OR tanggal_akhir >= tanggal_mulai)");
        DB::statement("ALTER TABLE aturan_dendas ADD CONSTRAINT denda_date_range_valid CHECK (tanggal_akhir IS NULL OR tanggal_akhir >= tanggal_mulai)");
        DB::statement("ALTER TABLE aturan_jatuh_tempos ADD CONSTRAINT jatuh_tempo_date_range_valid CHECK (tanggal_akhir IS NULL OR tanggal_akhir >= tanggal_mulai)");
        DB::statement("ALTER TABLE periode_pajaks ADD CONSTRAINT periode_date_range_valid CHECK (tanggal_akhir >= tanggal_mulai)");
    }

    private function dropPostgresConstraints(): void
    {
        DB::statement('DROP INDEX IF EXISTS pembayarans_one_success_per_billing');
        DB::statement('DROP INDEX IF EXISTS sptpds_one_original_per_object_period');
        foreach (array_keys($this->checks) as $name) {
            $table = $this->checks[$name]['table'];
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
        }
    }

    private function createMysqlConstraints(): void
    {
        // MySQL/MariaDB tidak mendukung partial unique index. Gunakan generated
        // column yang nullable + unique index agar aturan tetap concurrency-safe.
        DB::statement("ALTER TABLE sptpds ADD COLUMN active_original_key VARCHAR(64) GENERATED ALWAYS AS (CASE WHEN jenis_laporan IN ('NORMAL', 'NIHIL') AND status <> 'DIBATALKAN' THEN CONCAT(objek_pajak_id, '-', periode_pajak_id) ELSE NULL END) STORED");
        DB::statement('CREATE UNIQUE INDEX sptpds_one_original_per_object_period ON sptpds (active_original_key)');

        DB::statement("ALTER TABLE pembayarans ADD COLUMN active_success_billing_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status = 'BERHASIL' THEN billing_id ELSE NULL END) STORED");
        DB::statement('CREATE UNIQUE INDEX pembayarans_one_success_per_billing ON pembayarans (active_success_billing_id)');

        foreach ($this->checks as $name => $check) {
            DB::statement("ALTER TABLE {$check['table']} ADD CONSTRAINT {$name} CHECK ({$check['condition']})");
        }
    }

    private function dropMysqlConstraints(): void
    {
        DB::statement('DROP INDEX pembayarans_one_success_per_billing ON pembayarans');
        DB::statement('DROP INDEX sptpds_one_original_per_object_period ON sptpds');
        DB::statement('ALTER TABLE pembayarans DROP COLUMN active_success_billing_id');
        DB::statement('ALTER TABLE sptpds DROP COLUMN active_original_key');

        foreach ($this->checks as $name => $check) {
            DB::statement("ALTER TABLE {$check['table']} DROP CONSTRAINT {$name}");
        }
    }

    private function createSqliteConstraints(): void
    {
        // Fallback SQLite: partial unique index didukung langsung, sedangkan
        // CHECK constraint ditiru dengan trigger.
        DB::statement("CREATE UNIQUE INDEX sptpds_one_original_per_object_period ON sptpds (objek_pajak_id, periode_pajak_id) WHERE jenis_laporan IN ('NORMAL', 'NIHIL') AND status <> 'DIBATALKAN'");
        DB::statement("CREATE UNIQUE INDEX pembayarans_one_success_per_billing ON pembayarans (billing_id) WHERE status = 'BERHASIL'");

        foreach ($this->checks as $name => $check) {
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement(sprintf(
                    "CREATE TRIGGER %s_%s BEFORE %s ON %s FOR EACH ROW WHEN NOT (%s) BEGIN SELECT RAISE(ABORT, '%s'); END",
                    $name,
                    strtolower($event),
                    $event,
                    $check['table'],
                    $check['condition'],
                    $check['message'],
                ));
            }
        }
    }

    private function dropSqliteConstraints(): void
    {
        foreach (array_keys($this->checks) as $name) {
            foreach (['insert', 'update'] as $event) {
                DB::statement("DROP TRIGGER IF EXISTS {$name}_{$event}");
            }
        }
        DB::statement('DROP INDEX IF EXISTS pembayarans_one_success_per_billing');
        DB::statement('DROP INDEX IF EXISTS sptpds_one_original_per_object_period');
    }
};
