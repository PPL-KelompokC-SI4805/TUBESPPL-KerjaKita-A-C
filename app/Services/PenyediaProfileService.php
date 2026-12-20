<?php

namespace App\Services;

use App\Models\PenyediaProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PenyediaProfileService
{
    /**
     * Ambil profil organisasi penyedia yang sedang login (F-07).
     * Jika belum ada record profil, buat otomatis dengan firstOrCreate lalu muat ulang
     * agar nilai default database (seperti status_verifikasi) ikut terbaca.
     */
    public function getProfile(User $user): PenyediaProfile
    {
        $profile = PenyediaProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['nama_organisasi' => $user->name]
        );

        return $profile->fresh();
    }

    /**
     * Perbarui profil organisasi penyedia (F-08).
     * Jika nama organisasi berubah, nama pada tabel users ikut disinkronkan
     * (konsisten dengan AuthController::register yang memakai nama organisasi sebagai name).
     */
    public function updateProfile(User $user, array $data): PenyediaProfile
    {
        $profile = $this->getProfile($user);
        $profile->update($data);

        if (!empty($data['nama_organisasi']) && $user->name !== $data['nama_organisasi']) {
            $user->update(['name' => $data['nama_organisasi']]);
        }

        return $profile->fresh();
    }

    /**
     * Hapus file logo lama dari disk public secara aman (PBI-09):
     * hanya hapus jika file berada dalam direktori 'logo/' dan tidak lagi
     * direferensikan oleh akun penyedia lain.
     */
    private function deleteFileIfUnused(?string $path, int $excludeProfileId): void
    {
        if (empty($path) || !str_starts_with($path, 'logo/')) {
            return;
        }

        $stillUsedByAnother = PenyediaProfile::where('logo_path', $path)
            ->where('id', '!=', $excludeProfileId)
            ->exists();

        if (!$stillUsedByAnother) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Unggah atau ganti logo organisasi secara aman (F-09 / PBI-09).
     * File baru disimpan terlebih dahulu dan DB diperbarui sebelum logo lama dihapus,
     * sehingga logo lama tetap tersedia apabila proses penggantian gagal.
     *
     * @return array  ['profile' => PenyediaProfile, 'logo_url' => string]
     */
    public function uploadLogo(User $user, UploadedFile $file): array
    {
        $profile = $this->getProfile($user);
        $oldPath = $profile->logo_path;

        // Nama file unik agar penggantian berurutan tidak menimpa file lama sebelum tersimpan
        $filename = 'logo_' . $user->id . '_' . time() . '_' . Str::lower(Str::random(6)) . '.' . $file->extension();
        $newPath = $file->storeAs('logo', $filename, 'public');

        if (!$newPath) {
            throw new \RuntimeException('Gagal menyimpan file logo ke server. Logo sebelumnya tetap dipertahankan.');
        }

        try {
            $profile->update(['logo_path' => $newPath]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($newPath);
            throw $e;
        }

        if ($oldPath && $oldPath !== $newPath) {
            $this->deleteFileIfUnused($oldPath, $profile->id);
        }

        $freshProfile = $profile->fresh();

        return [
            'profile'  => $freshProfile,
            'logo_url' => $freshProfile->logo_url ?? asset('storage/' . $newPath),
        ];
    }

    /**
     * Hapus logo dari storage (jika tidak dipakai akun lain) dan kosongkan kolom logo_path (F-09 / PBI-09).
     *
     * @throws \Exception  jika penyedia belum memiliki logo
     */
    public function deleteLogo(User $user): PenyediaProfile
    {
        $profile = $this->getProfile($user);

        if (!$profile->logo_path) {
            throw new \Exception('Anda belum memiliki logo organisasi yang dapat dihapus.');
        }

        $oldPath = $profile->logo_path;
        $updated = $profile->update(['logo_path' => null]);

        if (!$updated) {
            throw new \RuntimeException('Gagal memperbarui data logo di database. File logo tetap dipertahankan.');
        }

        $this->deleteFileIfUnused($oldPath, $profile->id);

        return $profile->fresh();
    }

    /**
     * Helper: URL publik logo yang terverifikasi keberadaannya di storage (null jika belum ada / hilang).
     */
    public function logoUrl(PenyediaProfile $profile): ?string
    {
        return $profile->logo_url;
    }

    /**
     * Helper: URL logo default KerjaKita jika organisasi belum mengunggah logo.
     */
    public function defaultLogoUrl(): string
    {
        return asset(PenyediaProfile::DEFAULT_LOGO_ASSET);
    }
}
