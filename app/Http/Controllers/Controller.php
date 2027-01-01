<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;

abstract class Controller
{
    /**
     * Catat satu aktivitas pengguna ke tabel audit_logs.
     *
     * @param  string  $aktivitas  kode aktivitas, mis. 'WP_CREATE'
     * @param  string|null  $tabel  nama tabel yang diubah
     * @param  int|null  $recordId  id baris yang diubah
     * @param  array|null  $sebelum  data sebelum perubahan
     * @param  array|null  $sesudah  data sesudah perubahan
     * @param  int|null  $actorId  id pelaku (default: pengguna yang sedang login)
     */
    protected function recordAudit(
        string $aktivitas,
        ?string $tabel = null,
        ?int $recordId = null,
        ?array $sebelum = null,
        ?array $sesudah = null,
        ?int $actorId = null,
    ): AuditLog {
        // Saat dijalankan dari console (seeder/command) tidak ada request HTTP.
        $request = app()->runningInConsole() ? null : request();
        $userAgent = $request?->userAgent();
        $userAgent = $userAgent ? substr($userAgent, 0, 500) : null;

        $actor = $actorId !== null ? User::find($actorId) : auth()->user();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'nama_user' => $actor?->name,
            'aktivitas' => $aktivitas,
            'nama_tabel' => $tabel,
            'record_id' => $recordId,
            'data_sebelum' => $sebelum,
            'data_sesudah' => $sesudah,
            'ip_address' => $request?->ip(),
            'user_agent' => $userAgent,
        ]);
    }
}
