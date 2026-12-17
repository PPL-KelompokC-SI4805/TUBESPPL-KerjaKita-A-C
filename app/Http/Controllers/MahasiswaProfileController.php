<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMahasiswaProfileRequest;
use App\Http\Requests\UploadCvRequest;
use App\Services\MahasiswaProfileService;
use App\Services\ProfilSinkronisasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MahasiswaProfileController extends Controller
{
    /**
     * @var \App\Services\MahasiswaProfileService
     */
    protected MahasiswaProfileService $service;

    protected ProfilSinkronisasiService $sinkronisasiService;

    public function __construct(
        MahasiswaProfileService $service,
        ?ProfilSinkronisasiService $sinkronisasiService = null
    ) {
        $this->service             = $service;
        $this->sinkronisasiService = $sinkronisasiService ?? new ProfilSinkronisasiService();
    }

    // ─────────────────────────────────────────────────────────────
    //  F-04 : Melihat Profil Mahasiswa
    //  GET /api/mahasiswa/profile
    // ─────────────────────────────────────────────────────────────
    /**
     * Mengambil data profil lengkap mahasiswa yang sedang login,
     * beserta email dari tabel users.
     * Jika profil belum ada, otomatis dibuat record kosong (firstOrCreate).
     */
    public function show(Request $request): JsonResponse
    {
        $user    = $request->user();
        $profile = $this->service->getProfile($user);

        return response()->json([
            'success' => true,
            'message' => 'Data profil mahasiswa berhasil diambil.',
            'data'    => [
                'email'                    => $user->email,
                ...$profile->toArray(),
                'kelengkapan_profil_wajib' => $this->sinkronisasiService->evaluasiKelengkapanProfilWajib($profile),
            ],
        ], 200);
    }

    // ─────────────────────────────────────────────────────────────
    //  F-05 : Mengubah Profil Mahasiswa
    //  PUT /api/mahasiswa/profile
    // ─────────────────────────────────────────────────────────────
    /**
     * Memperbarui data profil mahasiswa menggunakan Form Request Validation.
     */
    public function update(UpdateMahasiswaProfileRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $profile   = $this->service->updateProfile($request->user(), $validated);

        return response()->json([
            'success' => true,
            'message' => 'Profil mahasiswa berhasil diperbarui.',
            'data'    => [
                'email'                    => $request->user()->email,
                ...$profile->toArray(),
                'kelengkapan_profil_wajib' => $this->sinkronisasiService->evaluasiKelengkapanProfilWajib($profile),
            ],
        ], 200);
    }

    // ─────────────────────────────────────────────────────────────
    //  F-06 : Unggah / Ganti CV
    //  POST /api/mahasiswa/profile/cv
    // ─────────────────────────────────────────────────────────────
    /**
     * Mengunggah atau mengganti berkas CV.
     * Validasi sisi server: wajib PDF, maks 2 MB.
     * Jika CV lama ada, file fisik dihapus sebelum disimpan ulang.
     * Mengembalikan URL publik file CV yang baru.
     */
    public function uploadCv(UploadCvRequest $request): JsonResponse
    {
        $result = $this->service->uploadCv($request->user(), $request->file('cv'));

        return response()->json([
            'success' => true,
            'message' => 'File CV berhasil diunggah.',
            'data'    => [
                'cv_file_path' => $result['profile']->cv_file_path,
                'cv_url'       => $result['cv_url'],
            ],
        ], 200);
    }

    // ─────────────────────────────────────────────────────────────
    //  F-06 : Hapus CV
    //  DELETE /api/mahasiswa/profile/cv
    // ─────────────────────────────────────────────────────────────
    /**
     * Menghapus file fisik CV dari storage dan mengosongkan kolom cv_file_path.
     */
    public function deleteCv(Request $request): JsonResponse
    {
        try {
            $profile = $this->service->deleteCv($request->user());

            return response()->json([
                'success' => true,
                'message' => 'File CV berhasil dihapus.',
                'data'    => [
                    'cv_file_path' => $profile->cv_file_path,
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    // ─────────────────────────────────────────────────────────────
    //  F-19 (PBI-19) : Unggah / Ganti Transkrip Nilai PDF
    //  POST /api/mahasiswa/profile/transkrip
    // ─────────────────────────────────────────────────────────────
    public function uploadTranskrip(Request $request): JsonResponse
    {
        $request->validate([
            'transkrip' => ['required', 'file', 'mimes:pdf', 'max:2048'],
        ], [
            'transkrip.required' => 'Berkas transkrip nilai wajib dipilih.',
            'transkrip.mimes'    => 'Format transkrip nilai harus berupa PDF (.pdf).',
            'transkrip.max'      => 'Ukuran file transkrip nilai maksimal 2 MB.',
        ]);

        $result = $this->service->uploadTranskrip($request->user(), $request->file('transkrip'));

        return response()->json([
            'success' => true,
            'message' => 'File Transkrip Nilai berhasil diunggah.',
            'data'    => [
                'transkrip_file_path' => $result['profile']->transkrip_file_path,
                'transkrip_url'       => $result['transkrip_url'],
            ],
        ], 200);
    }

    // ─────────────────────────────────────────────────────────────
    //  F-19 (PBI-19) : Hapus Transkrip Nilai PDF
    //  DELETE /api/mahasiswa/profile/transkrip
    // ─────────────────────────────────────────────────────────────
    public function deleteTranskrip(Request $request): JsonResponse
    {
        try {
            $profile = $this->service->deleteTranskrip($request->user());

            return response()->json([
                'success' => true,
                'message' => 'File Transkrip Nilai berhasil dihapus.',
                'data'    => [
                    'transkrip_file_path' => $profile->transkrip_file_path,
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    // ─────────────────────────────────────────────────────────────
    //  F-20 (PBI-20) : Dashboard Statistik & Overview Mahasiswa
    //  GET /api/mahasiswa/dashboard-stats
    // ─────────────────────────────────────────────────────────────
    public function dashboardStats(Request $request): JsonResponse
    {
        $user    = $request->user();
        $profile = $this->service->getProfile($user);

        // Evaluasi 11 indikator kelengkapan profil mahasiswa
        $checklist = [
            ['key' => 'nama_lengkap',       'label' => 'Nama Lengkap',          'filled' => !empty($profile->nama_lengkap)],
            ['key' => 'nim',                'label' => 'NIM',                   'filled' => !empty($profile->nim)],
            ['key' => 'universitas',        'label' => 'Universitas',           'filled' => !empty($profile->universitas)],
            ['key' => 'program_studi',      'label' => 'Program Studi',         'filled' => !empty($profile->program_studi)],
            ['key' => 'semester',           'label' => 'Semester Aktif',        'filled' => !empty($profile->semester)],
            ['key' => 'domisili',           'label' => 'Domisili',              'filled' => !empty($profile->domisili)],
            ['key' => 'keahlian',           'label' => 'Keahlian / Skill',      'filled' => !empty($profile->keahlian)],
            ['key' => 'ketersediaan_waktu', 'label' => 'Ketersediaan Waktu',    'filled' => !empty($profile->ketersediaan_waktu)],
            ['key' => 'cv_file_path',       'label' => 'Dokumen CV (PDF)',      'filled' => !empty($profile->cv_file_path)],
            ['key' => 'transkrip_file_path','label' => 'Transkrip Nilai (PDF)', 'filled' => !empty($profile->transkrip_file_path)],
            ['key' => 'portofolio_url',     'label' => 'Tautan Portofolio',     'filled' => !empty($profile->portofolio_url)],
        ];

        $totalItems  = count($checklist);
        $filledItems = collect($checklist)->where('filled', true)->count();
        $percentage  = (int) round(($filledItems / $totalItems) * 100);

        // Statistik Lamaran Mahasiswa (Sudah Diterima vs Belum Diterima)
        $lamaranQuery    = \App\Models\Lamaran::where('mahasiswa_id', $profile->id);
        $totalLamaran    = (clone $lamaranQuery)->count();
        $lamaranDiterima = (clone $lamaranQuery)->where('status_lamaran', 'Diterima')->count();
        $lamaranBelum    = (clone $lamaranQuery)->where('status_lamaran', '!=', 'Diterima')->count();

        // Lowongan Tersimpan
        $totalTersimpan = \App\Models\LowonganTersimpan::where('mahasiswa_id', $profile->id)->count();

        // 3 Lamaran Terbaru
        $lamaranTerbaru = \App\Models\Lamaran::with(['lowongan.penyedia'])
            ->where('mahasiswa_id', $profile->id)
            ->latest()
            ->take(3)
            ->get()
            ->map(function ($item) {
                return [
                    'id'             => $item->id,
                    'judul_posisi'   => $item->lowongan->judul_posisi ?? '-',
                    'perusahaan'     => $item->lowongan->penyedia->nama_organisasi ?? 'Mitra KerjaKita',
                    'status_lamaran' => $item->status_lamaran,
                    'tanggal_kirim'  => $item->created_at ? $item->created_at->format('d M Y') : '-',
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Statistik dashboard mahasiswa berhasil diambil.',
            'data'    => [
                'kelengkapan_profil' => [
                    'persentase'   => $percentage,
                    'terisi'       => $filledItems,
                    'total'        => $totalItems,
                    'status_label' => $percentage === 100 ? 'Profil Lengkap' : ($percentage >= 70 ? 'Hampir Lengkap' : 'Perlu Dilengkapi'),
                    'checklist'    => $checklist,
                ],
                'statistik_lamaran' => [
                    'total_lamaran'    => $totalLamaran,
                    'sudah_diterima'   => $lamaranDiterima,
                    'belum_diterima'   => $lamaranBelum,
                    'lowongan_simpan'  => $totalTersimpan,
                ],
                'lamaran_terbaru' => $lamaranTerbaru,
            ],
        ], 200);
    }
}
