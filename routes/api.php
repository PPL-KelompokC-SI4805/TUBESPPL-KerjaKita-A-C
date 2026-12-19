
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

// Route yang memerlukan autentikasi (Sanctum)
Route::middleware('auth:sanctum')->group(function () {

    // Profil Mahasiswa
    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->group(function () {

        // Melihat profil mahasiswa
        Route::get(API_PROFILE, [MahasiswaProfileController::class, 'show']);

        // Mengubah profil mahasiswa
        Route::put(API_PROFILE, [MahasiswaProfileController::class, 'update']);

        // Unggah / ganti CV
        Route::post(API_PROFILE_URI . '/cv', [MahasiswaProfileController::class, 'uploadCv']);

        // Hapus CV
        Route::delete(API_PROFILE_URI . '/cv', [MahasiswaProfileController::class, 'deleteCv']);

        // Unggah / ganti & hapus Transkrip Nilai
        Route::post(API_PROFILE_URI . '/transkrip', [MahasiswaProfileController::class, 'uploadTranskrip']);
        Route::delete(API_PROFILE_URI . '/transkrip', [MahasiswaProfileController::class, 'deleteTranskrip']);

        // Pencarian Lowongan
        Route::get('/lowongan', [LowonganController::class, 'index']);
        Route::get('/lowongan/categories', [LowonganController::class, 'categories']);
        Route::get('/lowongan/{id}', [LowonganController::class, 'show']);

        // Lowongan Tersimpan
        Route::get('/lowongan-tersimpan', [LowonganTersimpanController::class, 'index']);
        Route::post('/lowongan-tersimpan', [LowonganTersimpanController::class, 'store']);
        Route::put('/lowongan-tersimpan/{id}', [LowonganTersimpanController::class, 'update']);
        Route::delete('/lowongan-tersimpan/{id}', [LowonganTersimpanController::class, 'destroy']);

        // Lamaran Mahasiswa
        Route::prefix('lamaran')->controller(LamaranController::class)->group(function () {
            $detailUri = '/{id}';

            Route::get('/', 'index');
            Route::post('/', 'store');

            Route::get($detailUri, 'show');
            Route::put($detailUri, 'update');
            Route::delete($detailUri, 'destroy');
        });
    });

    // Profil Penyedia
    Route::middleware('role:penyedia')->prefix('penyedia')->group(function () {

        // Melihat profil organisasi
        Route::get(API_PROFILE, [PenyediaProfileController::class, 'show']);

        // Mengubah profil organisasi
        Route::put(API_PROFILE, [PenyediaProfileController::class, 'update']);

        // Unggah / ganti logo
        Route::post(API_PROFILE_URI . '/logo', [PenyediaProfileController::class, 'uploadLogo']);

        // Hapus logo
        Route::delete(API_PROFILE_URI . '/logo', [PenyediaProfileController::class, 'deleteLogo']);

        // Daftar Pelamar Lowongan
        Route::get('/lowongan/{id}/pelamar', [PelamarController::class, 'index']);

        // Unduh CV pelamar
        Route::get(API_LAMARAN_ID_URI . '/cv', [PelamarController::class, 'unduhCv']);
        Route::patch(API_LAMARAN_ID_URI . '/status', [PelamarController::class, 'updateStatus']);
    });

    // Dashboard Statistik & Overview Mahasiswa
    Route::get('/dashboard-stats', [MahasiswaProfileController::class, 'dashboardStats']);

});
    