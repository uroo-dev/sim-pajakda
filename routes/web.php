<?php

use App\Http\Controllers\AturanDendaController;
use App\Http\Controllers\AturanJatuhTempoController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\JenisPajakController;
use App\Http\Controllers\KecamatanController;
use App\Http\Controllers\KelurahanController;
use App\Http\Controllers\ObjekPajakController;
use App\Http\Controllers\PortalBillingController;
use App\Http\Controllers\PortalDashboardController;
use App\Http\Controllers\PortalKetetapanController;
use App\Http\Controllers\PortalObjekPajakController;
use App\Http\Controllers\PortalPembayaranController;
use App\Http\Controllers\PortalSptpdController;
use App\Http\Controllers\TargetPajakController;
use App\Http\Controllers\TarifPajakController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WajibPajakController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware(['role:SUPER_ADMIN,PETUGAS_PENDAFTARAN', 'permission:wp.lihat'])
        ->name('dashboard');

    Route::prefix('portal')->name('portal.')->middleware('role:WAJIB_PAJAK')->group(function () {
        Route::get('/', [PortalDashboardController::class, 'index'])->name('dashboard');
        Route::get('/register-wp', [WajibPajakController::class, 'showSelfRegister'])->name('register-wp');
        Route::post('/register-wp', [WajibPajakController::class, 'selfRegister'])->name('register-wp.submit');
        Route::get('/objek-pajak', [PortalObjekPajakController::class, 'index'])->middleware('permission:op.lihat')->name('objek-pajak.index');
        Route::get('/objek-pajak/{objekPajak}', [PortalObjekPajakController::class, 'show'])->middleware('permission:op.lihat')->name('objek-pajak.show');
        Route::get('/sptpd', [PortalSptpdController::class, 'index'])->middleware('permission:sptpd.lihat')->name('sptpd.index');
        Route::get('/sptpd/create', [PortalSptpdController::class, 'create'])->middleware('permission:sptpd.lapor')->name('sptpd.create');
        Route::post('/sptpd', [PortalSptpdController::class, 'store'])->middleware('permission:sptpd.lapor')->name('sptpd.store');
        Route::get('/sptpd/{sptpd}', [PortalSptpdController::class, 'show'])->middleware('permission:sptpd.lihat')->name('sptpd.show');
        Route::get('/ketetapan', [PortalKetetapanController::class, 'index'])->middleware('permission:ketetapan.lihat')->name('ketetapan.index');
        Route::get('/ketetapan/{ketetapanPajak}', [PortalKetetapanController::class, 'show'])->middleware('permission:ketetapan.lihat')->name('ketetapan.show');
        Route::get('/billing', [PortalBillingController::class, 'index'])->middleware('permission:billing.lihat')->name('billing.index');
        Route::get('/billing/{billing}', [PortalBillingController::class, 'show'])->middleware('permission:billing.lihat')->name('billing.show');
        Route::get('/pembayaran', [PortalPembayaranController::class, 'index'])->middleware('permission:pembayaran.lihat')->name('pembayaran.index');
        Route::get('/pembayaran/{pembayaran}', [PortalPembayaranController::class, 'show'])->middleware('permission:pembayaran.lihat')->name('pembayaran.show');
    });

    Route::middleware('role:SUPER_ADMIN,PETUGAS_PENDAFTARAN')->group(function () {
        Route::prefix('wajib-pajak')->name('wajib-pajak.')->group(function () {
            Route::get('/', [WajibPajakController::class, 'index'])->middleware('permission:wp.lihat')->name('index');
            Route::get('/create', [WajibPajakController::class, 'create'])->middleware('permission:wp.kelola')->name('create');
            Route::post('/', [WajibPajakController::class, 'store'])->middleware('permission:wp.kelola')->name('store');
            Route::get('/{wajibPajak}', [WajibPajakController::class, 'show'])->middleware('permission:wp.lihat')->name('show');
            Route::get('/{wajibPajak}/edit', [WajibPajakController::class, 'edit'])->middleware('permission:wp.kelola')->name('edit');
            Route::put('/{wajibPajak}', [WajibPajakController::class, 'update'])->middleware('permission:wp.kelola')->name('update');
            Route::delete('/{wajibPajak}', [WajibPajakController::class, 'destroy'])->middleware('permission:wp.kelola')->name('destroy');
            Route::post('/{wajibPajak}/submit', [WajibPajakController::class, 'submit'])->middleware('permission:wp.kelola')->name('submit');
            Route::post('/{wajibPajak}/verify', [WajibPajakController::class, 'verify'])->middleware('permission:wp.verifikasi')->name('verify');
            Route::post('/{wajibPajak}/reject', [WajibPajakController::class, 'reject'])->middleware('permission:wp.verifikasi')->name('reject');
            Route::post('/{wajibPajak}/nonaktif', [WajibPajakController::class, 'nonaktif'])->middleware('permission:wp.kelola')->name('nonaktif');
            Route::post('/{wajibPajak}/aktifkan', [WajibPajakController::class, 'aktifkan'])->middleware('permission:wp.kelola')->name('aktifkan');
            Route::post('/{wajibPajak}/lampiran', [WajibPajakController::class, 'uploadLampiran'])->middleware('permission:wp.kelola')->name('lampiran.upload');
            Route::delete('/{wajibPajak}/lampiran/{lampiran}', [WajibPajakController::class, 'deleteLampiran'])->middleware('permission:wp.kelola')->name('lampiran.delete');
        });

        Route::prefix('objek-pajak')->name('objek-pajak.')->group(function () {
            Route::get('/', [ObjekPajakController::class, 'index'])->middleware('permission:op.lihat')->name('index');
            Route::get('/create', [ObjekPajakController::class, 'create'])->middleware('permission:op.kelola')->name('create');
            Route::post('/', [ObjekPajakController::class, 'store'])->middleware('permission:op.kelola')->name('store');
            Route::get('/{objekPajak}', [ObjekPajakController::class, 'show'])->middleware('permission:op.lihat')->name('show');
            Route::get('/{objekPajak}/edit', [ObjekPajakController::class, 'edit'])->middleware('permission:op.kelola')->name('edit');
            Route::put('/{objekPajak}', [ObjekPajakController::class, 'update'])->middleware('permission:op.kelola')->name('update');
            Route::delete('/{objekPajak}', [ObjekPajakController::class, 'destroy'])->middleware('permission:op.kelola')->name('destroy');
            Route::post('/{objekPajak}/submit', [ObjekPajakController::class, 'submit'])->middleware('permission:op.kelola')->name('submit');
            Route::post('/{objekPajak}/verify', [ObjekPajakController::class, 'verify'])->middleware('permission:op.verifikasi')->name('verify');
            Route::post('/{objekPajak}/reject', [ObjekPajakController::class, 'reject'])->middleware('permission:op.verifikasi')->name('reject');
            Route::post('/{objekPajak}/nonaktif', [ObjekPajakController::class, 'nonaktif'])->middleware('permission:op.kelola')->name('nonaktif');
            Route::post('/{objekPajak}/aktifkan', [ObjekPajakController::class, 'aktifkan'])->middleware('permission:op.kelola')->name('aktifkan');
            Route::post('/{objekPajak}/lampiran', [ObjekPajakController::class, 'uploadLampiran'])->middleware('permission:op.kelola')->name('lampiran.upload');
            Route::delete('/{objekPajak}/lampiran/{lampiran}', [ObjekPajakController::class, 'deleteLampiran'])->middleware('permission:op.kelola')->name('lampiran.delete');
        });
    });

    Route::middleware('role:SUPER_ADMIN')->group(function () {
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->middleware('permission:user.lihat')->name('index');
            Route::get('/create', [UserController::class, 'create'])->middleware('permission:user.kelola')->name('create');
            Route::post('/', [UserController::class, 'store'])->middleware('permission:user.kelola')->name('store');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->middleware('permission:user.kelola')->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->middleware('permission:user.kelola')->name('update');
            Route::post('/{user}/deactivate', [UserController::class, 'deactivate'])->middleware('permission:user.kelola')->name('deactivate');
            Route::post('/{user}/activate', [UserController::class, 'activate'])->middleware('permission:user.kelola')->name('activate');
        });
        Route::prefix('audit-logs')->name('audit-logs.')->middleware('permission:audit.lihat')->group(function () {
            Route::get('/', [AuditLogController::class, 'index'])->name('index');
            Route::get('/{auditLog}', [AuditLogController::class, 'show'])->name('show');
        });
        Route::prefix('master/wilayah')->middleware('permission:master.kelola')->group(function () {
            Route::resource('kecamatan', KecamatanController::class)->except(['show'])->names([
                'index' => 'master.kecamatan.index', 'create' => 'master.kecamatan.create', 'store' => 'master.kecamatan.store',
                'edit' => 'master.kecamatan.edit', 'update' => 'master.kecamatan.update', 'destroy' => 'master.kecamatan.destroy',
            ]);
            Route::resource('kelurahan', KelurahanController::class)->except(['show'])->names([
                'index' => 'master.kelurahan.index', 'create' => 'master.kelurahan.create', 'store' => 'master.kelurahan.store',
                'edit' => 'master.kelurahan.edit', 'update' => 'master.kelurahan.update', 'destroy' => 'master.kelurahan.destroy',
            ]);
        });
        Route::prefix('master/jenis-pajak')->name('master.jenis-pajak.')->middleware('permission:master.kelola')->group(function () {
            Route::get('/', [JenisPajakController::class, 'index'])->name('index');
            Route::get('/create', [JenisPajakController::class, 'create'])->name('create');
            Route::post('/', [JenisPajakController::class, 'store'])->name('store');
            Route::get('/{jenisPajak}/edit', [JenisPajakController::class, 'edit'])->name('edit');
            Route::put('/{jenisPajak}', [JenisPajakController::class, 'update'])->name('update');
            Route::post('/{jenisPajak}/toggle', [JenisPajakController::class, 'toggleStatus'])->name('toggle');
        });
        Route::prefix('master/tarif-pajak')->name('master.tarif-pajak.')->middleware('permission:master.kelola')->group(function () {
            Route::get('/', [TarifPajakController::class, 'index'])->name('index');
            Route::get('/create', [TarifPajakController::class, 'create'])->name('create');
            Route::post('/', [TarifPajakController::class, 'store'])->name('store');
            Route::get('/{tarifPajak}/edit', [TarifPajakController::class, 'edit'])->name('edit');
            Route::put('/{tarifPajak}', [TarifPajakController::class, 'update'])->name('update');
        });
        Route::prefix('master/aturan-jatuh-tempo')->name('master.aturan-jatuh-tempo.')->middleware('permission:master.kelola')->group(function () {
            Route::get('/', [AturanJatuhTempoController::class, 'index'])->name('index');
            Route::get('/create', [AturanJatuhTempoController::class, 'create'])->name('create');
            Route::post('/', [AturanJatuhTempoController::class, 'store'])->name('store');
            Route::get('/{aturanJatuhTempo}/edit', [AturanJatuhTempoController::class, 'edit'])->name('edit');
            Route::put('/{aturanJatuhTempo}', [AturanJatuhTempoController::class, 'update'])->name('update');
        });
        Route::prefix('master/aturan-denda')->name('master.aturan-denda.')->middleware('permission:master.kelola')->group(function () {
            Route::get('/', [AturanDendaController::class, 'index'])->name('index');
            Route::get('/create', [AturanDendaController::class, 'create'])->name('create');
            Route::post('/', [AturanDendaController::class, 'store'])->name('store');
            Route::get('/{aturanDenda}/edit', [AturanDendaController::class, 'edit'])->name('edit');
            Route::put('/{aturanDenda}', [AturanDendaController::class, 'update'])->name('update');
        });
        Route::prefix('master/target-pajak')->name('master.target-pajak.')->middleware('permission:master.kelola')->group(function () {
            Route::get('/', [TargetPajakController::class, 'index'])->name('index');
            Route::get('/create', [TargetPajakController::class, 'create'])->name('create');
            Route::post('/', [TargetPajakController::class, 'store'])->name('store');
            Route::get('/{targetPajak}/edit', [TargetPajakController::class, 'edit'])->name('edit');
            Route::put('/{targetPajak}', [TargetPajakController::class, 'update'])->name('update');
            Route::delete('/{targetPajak}', [TargetPajakController::class, 'destroy'])->name('destroy');
        });
    });

    Route::prefix('pdf')->name('pdf.')->middleware('role:SUPER_ADMIN,PETUGAS_PENDAFTARAN,WAJIB_PAJAK')->group(function () {
        Route::get('/sptpd/{sptpd}', [DokumenController::class, 'sptpd'])->middleware('permission:sptpd.lihat')->name('sptpd');
        Route::get('/ketetapan/{ketetapanPajak}', [DokumenController::class, 'ketetapan'])->middleware('permission:ketetapan.lihat')->name('ketetapan');
        Route::get('/billing/{billing}', [DokumenController::class, 'billing'])->middleware('permission:billing.lihat')->name('billing');
        Route::get('/pembayaran/{pembayaran}', [DokumenController::class, 'pembayaran'])->middleware('permission:pembayaran.lihat')->name('pembayaran');
        Route::get('/kartu-npwpd/{wajibPajak}', [DokumenController::class, 'kartuNpwpd'])->middleware('permission:wp.lihat')->name('kartu-npwpd');
        Route::get('/kartu-nopd/{objekPajak}', [DokumenController::class, 'kartuNopd'])->middleware('permission:op.lihat')->name('kartu-nopd');
    });
});
