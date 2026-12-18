<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MahasiswaProfileController;
use App\Http\Controllers\PenyediaProfileController;
use App\Http\Controllers\LowonganController;
use App\Http\Controllers\LowonganTersimpanController;
use App\Http\Controllers\LamaranController;
use App\Http\Controllers\PelamarController;

if (! defined('API_PROFILE')) {
    define('API_PROFILE', '/profile');
}

if (! defined('API_PROFILE_URI')) {
    define('API_PROFILE_URI', API_PROFILE);
}

if (! defined('API_LAMARAN_ID_URI')) {
    define('API_LAMARAN_ID_URI', '/lamaran/{id}');
}

// ─── Route yang memerlukan autentikasi (Sanctum) ─────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // ─── Profil Mahasiswa (M2: F-04, F-05, F-06) ─────────────────
    // Hanya pengguna dengan role 'mahasiswa' yang dapat mengakses.
    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->group(function () {

        // F-04: Melihat profil mahasiswa
        Route::get(API_PROFILE, [MahasiswaProfileController::class, 'show']);

        // F-05: Mengubah profil mahasiswa
        Route::put(API_PROFILE, [MahasiswaProfileController::class, 'update']);

        // F-06: Unggah / ganti CV
        Route::post(API_PROFILE_URI . '/cv', [MahasiswaProfileController::class, 'uploadCv']);

        // F-06: Hapus CV
        Route::delete(API_PROFILE_URI . '/cv', [MahasiswaProfileController::class, 'deleteCv']);

        // F-19 (PBI-19): Unggah / ganti & hapus Transkrip Nilai
        Route::post(API_PROFILE_URI . '/transkrip', [MahasiswaProfileController::class, 'uploadTranskrip']);
        Route::delete(API_PROFILE_URI . '/transkrip', [MahasiswaProfileController::class, 'deleteTranskrip']);

        // ─── Pencarian Lowongan (M5: F-13, F-14) ─────────────────
        Route::get('/lowongan', [LowonganController::class, 'index']);
        Route::get('/lowongan/categories', [LowonganController::class, 'categories']);
        Route::get('/lowongan/{id}', [LowonganController::class, 'show']);

        // ─── Lowongan Tersimpan (M5: F-15) ──────────────────────
        Route::get('/lowongan-tersimpan', [LowonganTersimpanController::class, 'index']);
        Route::post('/lowongan-tersimpan', [LowonganTersimpanController::class, 'store']);
        Route::put('/lowongan-tersimpan/{id}', [LowonganTersimpanController::class, 'update']);
        Route::delete('/lowongan-tersimpan/{id}', [LowonganTersimpanController::class, 'destroy']);

        // ─── Lamaran Mahasiswa (M6) ─────────────────────────────
        Route::prefix('lamaran')->controller(LamaranController::class)->group(function () {
            $detailUri = '/{id}';

            Route::get('/', 'index');
            Route::post('/', 'store');

            Route::get($detailUri, 'show');
            Route::put($detailUri, 'update');
            Route::delete($detailUri, 'destroy');
        });
    });

    // ─── Profil Penyedia (M3: F-07, F-08, F-09) ──────────────────
    // Hanya pengguna dengan role 'penyedia' yang dapat mengakses.
    Route::middleware('role:penyedia')->prefix('penyedia')->group(function () {

        // F-07: Melihat profil organisasi
        Route::get(API_PROFILE, [PenyediaProfileController::class, 'show']);

        // F-08: Mengubah profil organisasi
        Route::put(API_PROFILE, [PenyediaProfileController::class, 'update']);

        // F-09: Unggah / ganti logo
        Route::post(API_PROFILE_URI . '/logo', [PenyediaProfileController::class, 'uploadLogo']);

        // F-09: Hapus logo
        Route::delete(API_PROFILE_URI . '/logo', [PenyediaProfileController::class, 'deleteLogo']);

        // ─── Daftar Pelamar Lowongan (M6) ───────────────────────
        Route::get('/lowongan/{id}/pelamar', [PelamarController::class, 'index']);
        
        Route::get(API_LAMARAN_ID_URI . '/cv', [PelamarController::class, 'unduhCv']);
        Route::patch(API_LAMARAN_ID_URI . '/status', [PelamarController::class, 'updateStatus']);
    });

    // F-20 (PBI-20): Dashboard Statistik & Overview Mahasiswa
    Route::get('/dashboard-stats', [MahasiswaProfileController::class, 'dashboardStats']);

});