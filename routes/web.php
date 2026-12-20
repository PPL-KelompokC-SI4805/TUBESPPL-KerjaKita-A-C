<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LowonganController;

if (! defined('ROUTE_LOGIN')) {
    define('ROUTE_LOGIN', '/login');
}

if (! defined('MAHASISWA_ONLY_ERROR_MESSAGE')) {
    define('MAHASISWA_ONLY_ERROR_MESSAGE', 'Halaman ini khusus untuk peran mahasiswa.');
}

Route::get('/', function () {
    return redirect(ROUTE_LOGIN);
});

// M7: Halaman Bantuan & Panduan Registrasi / Kemitraan (F-21 / PBI-21)
// Diletakkan di luar middleware auth & guest agar bisa diakses sebelum maupun sesudah login
Route::get('/bantuan', function () {
    return view('bantuan');
})->name('bantuan');

// Guest Routes (Belum Login)
Route::middleware('guest')->group(function () {
    Route::get(ROUTE_LOGIN, [AuthController::class, 'showLogin'])->name('login');
    Route::post(ROUTE_LOGIN, [AuthController::class, 'login']);
    
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'resetPassword'])->name('password.reset.custom');
});

// Authenticated Routes (Sudah Login -> Halaman Utama)
Route::middleware('auth')->group(function () {

    // PBI-20: Dashboard Utama & Statistik Overview Mahasiswa
    Route::get('/dashboard', function () {
        $user = Auth::user();
        $dashboardData = null;
        $penyediaDashboardData = null;

        if ($user->role === 'mahasiswa') {
            // nama_lengkap wajib diisi, jadi profil yang belum ada dibuat dengan nama akun
            $profile = \App\Models\MahasiswaProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['nama_lengkap' => $user->name]
            );

            $checklist = [
                ['label' => 'Nama Lengkap',          'filled' => !empty($profile->nama_lengkap)],
                ['label' => 'NIM',                   'filled' => !empty($profile->nim)],
                ['label' => 'Universitas',           'filled' => !empty($profile->universitas)],
                ['label' => 'Program Studi',         'filled' => !empty($profile->program_studi)],
                ['label' => 'Semester Aktif',        'filled' => !empty($profile->semester)],
                ['label' => 'Domisili',              'filled' => !empty($profile->domisili)],
                ['label' => 'Keahlian / Skill',      'filled' => !empty($profile->keahlian)],
                ['label' => 'Ketersediaan Waktu',    'filled' => !empty($profile->ketersediaan_waktu)],
                ['label' => 'Dokumen CV (PDF)',      'filled' => !empty($profile->cv_file_path)],
                ['label' => 'Transkrip Nilai (PDF)', 'filled' => !empty($profile->transkrip_file_path)],
                ['label' => 'Tautan Portofolio',     'filled' => !empty($profile->portofolio_url ?? $profile->portfolio_url)],
            ];

            $totalItems  = count($checklist);
            $filledItems = collect($checklist)->where('filled', true)->count();
            $percentage  = (int) round(($filledItems / $totalItems) * 100);

            $lamaranQuery    = \App\Models\Lamaran::where('mahasiswa_id', $profile->id);
            $totalLamaran    = (clone $lamaranQuery)->count();
            $lamaranDiterima = (clone $lamaranQuery)->where('status_lamaran', 'Diterima')->count();
            $lamaranBelum    = (clone $lamaranQuery)->where('status_lamaran', '!=', 'Diterima')->count();
            $totalTersimpan  = \App\Models\LowonganTersimpan::where('mahasiswa_id', $profile->id)->count();

            $lamaranTerbaru = \App\Models\Lamaran::with('lowongan')
                ->where('mahasiswa_id', $profile->id)
                ->latest()
                ->take(3)
                ->get();

            $lowonganTerbaru = app(\App\Services\LowonganService::class)->getLatestActiveLowongan(5);

            $dashboardData = [
                'persentase'       => $percentage,
                'terisi'           => $filledItems,
                'total'            => $totalItems,
                'status_label'     => $percentage === 100 ? 'Profil Lengkap' : ($percentage >= 70 ? 'Hampir Lengkap' : 'Perlu Dilengkapi'),
                'checklist'        => $checklist,
                'total_lamaran'    => $totalLamaran,
                'sudah_diterima'   => $lamaranDiterima,
                'belum_diterima'   => $lamaranBelum,
                'lowongan_simpan'  => $totalTersimpan,
                'lamaran_terbaru'  => $lamaranTerbaru,
                'lowongan_terbaru' => $lowonganTerbaru,
            ];
        } elseif ($user->role === 'penyedia') {
            $penyediaProfile = $user->penyediaProfile;
            $penyediaDashboardData = $penyediaProfile
                ? app(\App\Services\LowonganService::class)->getRingkasanPelamarPenyedia($penyediaProfile)
                : [
                    'total_lowongan'       => 0,
                    'lowongan_aktif'       => 0,
                    'lowongan_ditutup'     => 0,
                    'total_pelamar'        => 0,
                    'pelamar_terkirim'     => 0,
                    'pelamar_ditinjau'     => 0,
                    'pelamar_diterima'     => 0,
                    'pelamar_per_lowongan' => [],
                ];
        }

        return view('dashboard', [
            'dashboardData'         => $dashboardData,
            'penyediaDashboardData' => $penyediaDashboardData,
        ]);
    })->name('dashboard');

    // M2: Profil Mahasiswa & Kelola CV (F-04, F-05, F-06)
    Route::get('/mahasiswa/profil', function () {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa') {
            return redirect()->route('dashboard')->with('error', MAHASISWA_ONLY_ERROR_MESSAGE);
        }

        $token = $user->createToken('web-session-' . $user->id)->plainTextToken;

        return view('mahasiswa.profil', [
            'apiToken' => $token,
            'user' => $user,
        ]);
    })->name('mahasiswa.profil');

    // M4: Manajemen Lowongan (F-10, F-11, F-12)
    if (!defined('PENYEDIA_LOWONGAN_ID_URI')) {
        define('PENYEDIA_LOWONGAN_ID_URI', '/lowongan/{id}');
    }

    Route::middleware('role:penyedia')->prefix('penyedia')->name('penyedia.')->group(function () {
        Route::get('/lowongan', [LowonganController::class, 'index'])
            ->name('lowongan.index');

        Route::get('/lowongan/tambah', [LowonganController::class, 'create'])
            ->name('lowongan.create');

        Route::post('/lowongan', [LowonganController::class, 'store'])
            ->name('lowongan.store');

        Route::get(PENYEDIA_LOWONGAN_ID_URI, [LowonganController::class, 'show'])
            ->name('lowongan.show');

        Route::get(PENYEDIA_LOWONGAN_ID_URI . '/edit', [LowonganController::class, 'edit'])
            ->name('lowongan.edit');

        Route::put(PENYEDIA_LOWONGAN_ID_URI, [LowonganController::class, 'update'])
            ->name('lowongan.update');
        
        Route::patch(PENYEDIA_LOWONGAN_ID_URI . '/status', [LowonganController::class, 'toggleStatus'])
            ->name('lowongan.toggle-status');

        Route::delete(PENYEDIA_LOWONGAN_ID_URI, [LowonganController::class, 'destroy'])
            ->name('lowongan.destroy');

        Route::get(PENYEDIA_LOWONGAN_ID_URI . '/pelamar', function ($id) {
            $user = Auth::user();
            $profil = $user->penyediaProfile;
            abort_unless($profil, 404);

            $lowongan = $profil->lowongan()->findOrFail($id);   // 404 jika bukan milik penyedia ini
            $token = $user->createToken('web-session-' . $user->id)->plainTextToken;

            return view('penyedia.pelamar', [
                'apiToken' => $token,
                'user'     => $user,
                'lowongan' => $lowongan,
            ]);
        })->name('lowongan.pelamar');

        Route::get('/pelamar/ringkasan', [LowonganController::class, 'ringkasanPelamarPenyedia'])
            ->name('pelamar.ringkasan');
    });

    // M3: Profil Penyedia & Kelola Logo (F-07, F-08, F-09)
    Route::get('/penyedia/profil', function () {
        $user = Auth::user();
        if ($user->role !== 'penyedia') {
            return redirect()->route('dashboard')->with('error', 'Halaman ini khusus untuk peran penyedia.');
        }

        $token = $user->createToken('web-session-' . $user->id)->plainTextToken;

        return view('penyedia.profil', [
            'apiToken' => $token,
            'user' => $user,
        ]);
    })->name('penyedia.profil');

    // M5: Pencarian & Detail Lowongan Mahasiswa (F-13, F-14)
    Route::middleware('role:mahasiswa')->get('/mahasiswa/lowongan/terbaru', [LowonganController::class, 'latestForDashboard'])
        ->name('mahasiswa.lowongan.terbaru');

    Route::get('/mahasiswa/lowongan', function () {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa') {
            return redirect()->route('dashboard')->with('error', MAHASISWA_ONLY_ERROR_MESSAGE);
        }

        $token = $user->createToken('web-session-' . $user->id)->plainTextToken;

        return view('mahasiswa.lowongan', [
            'apiToken' => $token,
            'user' => $user,
        ]);
    })->name('mahasiswa.lowongan');

    // M5: Lowongan Tersimpan (F-15)
    Route::get('/mahasiswa/lowongan-tersimpan', function () {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa') {
            return redirect()->route('dashboard')->with('error', MAHASISWA_ONLY_ERROR_MESSAGE);
        }

        $token = $user->createToken('web-session-' . $user->id)->plainTextToken;

        return view('mahasiswa.lowongan_tersimpan', [
            'apiToken' => $token,
            'user' => $user,
        ]);
    })->name('mahasiswa.lowongan_tersimpan');

    // M6: Riwayat Lamaran Mahasiswa (F-16, F-17, F-18)
    Route::get('/mahasiswa/lamaran', function () {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa') {
            return redirect()->route('dashboard')->with('error', MAHASISWA_ONLY_ERROR_MESSAGE);
        }

        $token = $user->createToken('web-session-' . $user->id)->plainTextToken;

        return view('mahasiswa.lamaran', [
            'apiToken' => $token,
            'user' => $user,
        ]);
    })->name('mahasiswa.lamaran');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});