<?php

use App\Http\Controllers\Api\AturanDendaController;
use App\Http\Controllers\Api\AturanJatuhTempoController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\JenisPajakController;
use App\Http\Controllers\Api\KecamatanController;
use App\Http\Controllers\Api\KelurahanController;
use App\Http\Controllers\Api\KetetapanController;
use App\Http\Controllers\Api\ObjekPajakController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SptpdController;
use App\Http\Controllers\Api\TargetPajakController;
use App\Http\Controllers\Api\TarifPajakController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WajibPajakController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'account.active'])->group(function () {
        Route::prefix('auth')->group(function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
            Route::put('profile', [AuthController::class, 'updateProfile']);
            Route::put('password', [AuthController::class, 'updatePassword']);
        });

        Route::get('dashboard', [DashboardController::class, 'index'])
            ->middleware(['role:SUPER_ADMIN,PETUGAS_PENDAFTARAN,WAJIB_PAJAK', 'permission:wp.lihat']);

        Route::middleware('role:SUPER_ADMIN')->group(function () {
            Route::get('roles', [RoleController::class, 'index'])->middleware('permission:role.lihat');
            Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->middleware('permission:role.kelola');
            Route::prefix('users')->group(function () {
                Route::get('/', [UserController::class, 'index'])->middleware('permission:user.lihat');
                Route::get('/{user}', [UserController::class, 'show'])->middleware('permission:user.lihat');
                Route::post('/', [UserController::class, 'store'])->middleware('permission:user.kelola');
                Route::put('/{user}', [UserController::class, 'update'])->middleware('permission:user.kelola');
                Route::post('/{user}/deactivate', [UserController::class, 'deactivate'])->middleware('permission:user.kelola');
                Route::post('/{user}/activate', [UserController::class, 'activate'])->middleware('permission:user.kelola');
            });
            Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.lihat');
            Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])->middleware('permission:audit.lihat');
            Route::middleware('permission:master.kelola')->group(function () {
                Route::apiResource('wilayah/kecamatan', KecamatanController::class);
                Route::apiResource('wilayah/kelurahan', KelurahanController::class);
                Route::apiResource('jenis-pajak', JenisPajakController::class)->except(['destroy']);
                Route::post('jenis-pajak/{jenisPajak}/toggle', [JenisPajakController::class, 'toggleStatus']);
                Route::apiResource('tarif-pajak', TarifPajakController::class)->except(['destroy']);
                Route::apiResource('aturan-jatuh-tempo', AturanJatuhTempoController::class)->except(['destroy']);
                Route::apiResource('aturan-denda', AturanDendaController::class)->except(['destroy']);
                Route::apiResource('target-pajak', TargetPajakController::class);
            });
        });

        Route::middleware('role:SUPER_ADMIN,PETUGAS_PENDAFTARAN')->group(function () {
            Route::prefix('wajib-pajak')->group(function () {
                Route::get('search', [WajibPajakController::class, 'search'])->middleware('permission:wp.lihat');
                Route::get('/', [WajibPajakController::class, 'index'])->middleware('permission:wp.lihat');
                Route::post('/', [WajibPajakController::class, 'store'])->middleware('permission:wp.kelola');
                Route::get('/{wajibPajak}', [WajibPajakController::class, 'show'])->middleware('permission:wp.lihat');
                Route::put('/{wajibPajak}', [WajibPajakController::class, 'update'])->middleware('permission:wp.kelola');
                Route::delete('/{wajibPajak}', [WajibPajakController::class, 'destroy'])->middleware('permission:wp.kelola');
                Route::post('/{wajibPajak}/lampiran', [WajibPajakController::class, 'uploadLampiran'])->middleware('permission:wp.kelola');
                Route::delete('/{wajibPajak}/lampiran/{lampiran}', [WajibPajakController::class, 'deleteLampiran'])->middleware('permission:wp.kelola');
                Route::post('/{wajibPajak}/submit', [WajibPajakController::class, 'submit'])->middleware('permission:wp.kelola');
                Route::post('/{wajibPajak}/verify', [WajibPajakController::class, 'verify'])->middleware('permission:wp.verifikasi');
                Route::post('/{wajibPajak}/reject', [WajibPajakController::class, 'reject'])->middleware('permission:wp.verifikasi');
                Route::post('/{wajibPajak}/nonaktif', [WajibPajakController::class, 'nonaktif'])->middleware('permission:wp.kelola');
                Route::post('/{wajibPajak}/aktifkan', [WajibPajakController::class, 'aktifkan'])->middleware('permission:wp.kelola');
            });
            Route::prefix('objek-pajak')->group(function () {
                Route::get('atribut', [ObjekPajakController::class, 'atribut'])->middleware('permission:op.lihat');
                Route::post('/', [ObjekPajakController::class, 'store'])->middleware('permission:op.kelola');
                Route::put('/{objekPajak}', [ObjekPajakController::class, 'update'])->middleware('permission:op.kelola');
                Route::delete('/{objekPajak}', [ObjekPajakController::class, 'destroy'])->middleware('permission:op.kelola');
                Route::post('/{objekPajak}/lampiran', [ObjekPajakController::class, 'uploadLampiran'])->middleware('permission:op.kelola');
                Route::delete('/{objekPajak}/lampiran/{lampiran}', [ObjekPajakController::class, 'deleteLampiran'])->middleware('permission:op.kelola');
                Route::post('/{objekPajak}/submit', [ObjekPajakController::class, 'submit'])->middleware('permission:op.kelola');
                Route::post('/{objekPajak}/verify', [ObjekPajakController::class, 'verify'])->middleware('permission:op.verifikasi');
                Route::post('/{objekPajak}/reject', [ObjekPajakController::class, 'reject'])->middleware('permission:op.verifikasi');
                Route::post('/{objekPajak}/nonaktif', [ObjekPajakController::class, 'nonaktif'])->middleware('permission:op.kelola');
                Route::post('/{objekPajak}/aktifkan', [ObjekPajakController::class, 'aktifkan'])->middleware('permission:op.kelola');
            });
        });

        Route::middleware('role:SUPER_ADMIN,PETUGAS_PENDAFTARAN,WAJIB_PAJAK')->group(function () {
            Route::get('objek-pajak', [ObjekPajakController::class, 'index'])->middleware('permission:op.lihat');
            Route::get('objek-pajak/{objekPajak}', [ObjekPajakController::class, 'show'])->middleware('permission:op.lihat');
            Route::get('sptpd', [SptpdController::class, 'index'])->middleware('permission:sptpd.lihat');
            Route::get('sptpd/{sptpd}', [SptpdController::class, 'show'])->middleware('permission:sptpd.lihat');
            Route::get('ketetapan', [KetetapanController::class, 'index'])->middleware('permission:ketetapan.lihat');
            Route::get('ketetapan/{ketetapanPajak}', [KetetapanController::class, 'show'])->middleware('permission:ketetapan.lihat');
        });

        Route::middleware('role:WAJIB_PAJAK')->group(function () {
            Route::post('wajib-pajak/self-register', [WajibPajakController::class, 'selfRegister']);
            Route::post('sptpd', [SptpdController::class, 'store'])->middleware('permission:sptpd.lapor');
            Route::get('billing', [BillingController::class, 'index'])->middleware('permission:billing.lihat');
            Route::get('billing/{billing}', [BillingController::class, 'show'])->middleware('permission:billing.lihat');
            Route::get('pembayaran', [PembayaranController::class, 'index'])->middleware('permission:pembayaran.lihat');
            Route::get('pembayaran/{pembayaran}', [PembayaranController::class, 'show'])->middleware('permission:pembayaran.lihat');
        });
    });
});
