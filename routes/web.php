<?php

use App\Http\Controllers\{
    AbsensiController,
    ActivityLogController,
    CriteriaController,
    DashboardController,
    DriverController,
    DriverPortalController,
    LaporanController,
    NilaiController,
    PerhitunganController,
    ProfileController,
    RiwayatController,
    UserController
};
use Illuminate\Support\Facades\Route;

// Redirect awal sesuai status login & role
Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }
    return auth()->user()->isDriver()
        ? redirect()->route('driver.dashboard')
        : redirect()->route('dashboard');
});

// Route serving storage public (fallback Windows/shared hosting)
Route::get('/storage/{path}', function ($path) {
    if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
        abort(404);
    }
    $file = \Illuminate\Support\Facades\Storage::disk('public')->get($path);
    $type = \Illuminate\Support\Facades\Storage::disk('public')->mimeType($path) ?: 'image/jpeg';
    return response($file, 200)->header('Content-Type', $type);
})->where('path', '.*')->name('storage.local');

// Route Khusus Admin (Full akses SPK)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('drivers', DriverController::class)->except(['show', 'create', 'edit']);
    Route::resource('users', UserController::class)->except(['show', 'create', 'edit']);

    Route::post('/criterias/normalisasi', [CriteriaController::class, 'normalisasi'])->name('criterias.normalisasi');
    Route::resource('criterias', CriteriaController::class)->except(['show', 'create', 'edit'])
        ->parameters(['criterias' => 'criteria']);

    Route::get('/nilai', [NilaiController::class, 'index'])->name('nilai.index');
    Route::post('/nilai', [NilaiController::class, 'store'])->name('nilai.store');
    Route::get('/nilai/template', [NilaiController::class, 'template'])->name('nilai.template');
    Route::post('/nilai/import', [NilaiController::class, 'import'])->name('nilai.import');

    Route::get('/perhitungan', [PerhitunganController::class, 'index'])->name('perhitungan.index');
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');

    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');

    // Data Absensi
    Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
    Route::delete('/absensi/bulk-delete', [AbsensiController::class, 'bulkDelete'])->name('absensi.bulk-delete');
    Route::delete('/absensi/{absensi}', [AbsensiController::class, 'destroy'])->name('absensi.destroy');

    // Audit Trail: Log Aktivitas Sistem
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    Route::delete('/activity-logs/bulk-delete', [ActivityLogController::class, 'bulkDelete'])->name('activity-logs.bulk-delete');
    Route::delete('/activity-logs/{id}', [ActivityLogController::class, 'destroy'])->name('activity-logs.destroy');
});

// Route Khusus Driver (Tampilan Mobile-Friendly)
Route::middleware(['auth', 'role:driver'])->prefix('driver')->name('driver.')->group(function () {
    Route::get('/dashboard', [DriverPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/absensi', [DriverPortalController::class, 'absensi'])->name('absensi');
    Route::post('/absensi', [DriverPortalController::class, 'storeAbsensi'])->name('absensi.store');
    Route::get('/leaderboard', [DriverPortalController::class, 'leaderboard'])->name('leaderboard');
    Route::get('/laporan-pdf', [DriverPortalController::class, 'pdf'])->name('pdf');
    Route::get('/profile', [DriverPortalController::class, 'profile'])->name('profile');
    Route::post('/profile', [DriverPortalController::class, 'updateProfile'])->name('profile.update');
    Route::post('/password', [DriverPortalController::class, 'updatePassword'])->name('password.update');
});

// Route Bersama (Profile)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Route Bantuan Deployment Hosting Tanpa SSH (InfinityFree / cPanel)
Route::get('/maintenance-deploy-update', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $outputMigrate = \Illuminate\Support\Facades\Artisan::output();

        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        $outputOptimize = \Illuminate\Support\Facades\Artisan::output();

        return response("
            <div style='font-family: sans-serif; max-width: 600px; margin: 40px auto; padding: 25px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc;'>
                <h2 style='color: #16a34a; margin-top:0;'>✅ Update Database & Cache Berhasil!</h2>
                <p>Migrasi tabel dan pembersihan cache di InfinityFree telah selesai dijalankan.</p>
                <div style='background: #fff; padding: 15px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: monospace; font-size: 13px; white-space: pre-wrap;'><strong>Migrate:</strong>\n{$outputMigrate}\n<strong>Optimize:</strong>\n{$outputOptimize}</div>
                <div style='margin-top: 20px;'>
                    <a href='/login' style='display: inline-block; background: #00ADEF; color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: bold;'>Buka Halaman Login</a>
                </div>
            </div>
        ");
    } catch (\Throwable $e) {
        return response("
            <div style='font-family: sans-serif; max-width: 600px; margin: 40px auto; padding: 25px; border: 1px solid #fca5a5; border-radius: 12px; background: #fef2f2;'>
                <h2 style='color: #dc2626; margin-top:0;'>❌ Gagal Menjalankan Update:</h2>
                <pre style='background: #fff; padding: 15px; border-radius: 8px; border: 1px solid #fecaca; color: #991b1b;'>{$e->getMessage()}</pre>
            </div>
        ", 500);
    }
});

require __DIR__ . '/auth.php';
