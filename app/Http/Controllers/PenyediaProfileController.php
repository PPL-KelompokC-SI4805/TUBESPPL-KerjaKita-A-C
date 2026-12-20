<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePenyediaProfileRequest;
use App\Http\Requests\UploadLogoRequest;
use App\Models\PenyediaProfile;
use App\Models\User;
use App\Services\PenyediaProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PenyediaProfileController extends Controller
{
    /**
     * @var \App\Services\PenyediaProfileService
     */
    protected PenyediaProfileService $service;

    public function __construct(PenyediaProfileService $service)
    {
        $this->service = $service;
    }

    /**
     * Format waktu terakhir profil diperbarui dalam format ringkas berbahasa Indonesia (PBI-07).
     * Mengembalikan null jika timestamp tidak tersedia agar tidak menampilkan waktu palsu.
     */
    private function formatUpdatedAt(PenyediaProfile $profile): ?string
    {
        return $profile->updated_at
            ? $profile->updated_at->copy()->locale('id')->translatedFormat('d M Y, H:i')
            : null;
    }

    /**
     * Format payload profil organisasi secara konsisten (PBI-07 / PBI-23).
     */
    private function formatProfilePayload(User $user, PenyediaProfile $profile): array
    {
        return [
            ...$profile->toArray(),
            'email'                => $user->email,
            'logo_url'             => $this->service->logoUrl($profile),
            'default_logo_url'     => $this->service->defaultLogoUrl(),
            'kelengkapan'          => $profile->completenessSummary(),
            'verifikasi'           => $profile->verificationMeta(),
            'updated_at_formatted' => $this->formatUpdatedAt($profile),
        ];
    }

    // ─────────────────────────────────────────────────────────────
    //  F-07 : Melihat Profil Organisasi
    //  GET /api/penyedia/profile
    // ─────────────────────────────────────────────────────────────
    public function show(Request $request): JsonResponse
    {
        $user    = $request->user();
        $profile = $this->service->getProfile($user);

        return response()->json([
            'success' => true,
            'message' => 'Data profil organisasi berhasil diambil.',
            'data'    => $this->formatProfilePayload($user, $profile),
        ], 200);
    }

    // ─────────────────────────────────────────────────────────────
    //  F-08 : Mengubah Profil Organisasi
    //  PUT /api/penyedia/profile
    // ─────────────────────────────────────────────────────────────
    public function update(UpdatePenyediaProfileRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user      = $request->user();
        $profile   = $this->service->updateProfile($user, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Profil organisasi berhasil diperbarui.',
            'data'    => $this->formatProfilePayload($user, $profile),
        ], 200);
    }

    // ─────────────────────────────────────────────────────────────
    //  F-09 : Unggah / Ganti Logo
    //  POST /api/penyedia/profile/logo
    // ─────────────────────────────────────────────────────────────
    public function uploadLogo(UploadLogoRequest $request): JsonResponse
    {
        try {
            $result = $this->service->uploadLogo($request->user(), $request->file('logo'));

            return response()->json([
                'success' => true,
                'message' => 'Logo organisasi berhasil diunggah.',
                'data'    => [
                    'logo_path'            => $result['profile']->logo_path,
                    'logo_url'             => $result['logo_url'],
                    'default_logo_url'     => $this->service->defaultLogoUrl(),
                    'updated_at'           => $result['profile']->updated_at?->toIso8601String(),
                    'updated_at_formatted' => $this->formatUpdatedAt($result['profile']),
                ],
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Gagal mengunggah logo organisasi. Logo sebelumnya tetap dipertahankan.',
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────
    //  F-09 : Hapus Logo
    //  DELETE /api/penyedia/profile/logo
    // ─────────────────────────────────────────────────────────────
    public function deleteLogo(Request $request): JsonResponse
    {
        try {
            $profile = $this->service->deleteLogo($request->user());

            return response()->json([
                'success' => true,
                'message' => 'Logo organisasi berhasil dihapus.',
                'data'    => [
                    'logo_path'            => $profile->logo_path,
                    'logo_url'             => null,
                    'default_logo_url'     => $this->service->defaultLogoUrl(),
                    'updated_at'           => $profile->updated_at?->toIso8601String(),
                    'updated_at_formatted' => $this->formatUpdatedAt($profile),
                ],
            ], 200);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }
}
