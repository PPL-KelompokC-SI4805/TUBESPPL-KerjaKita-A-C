<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PenyediaProfileTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_penyedia_dapat_mengambil_data_profil_organisasi(): void
    {
        $user = User::factory()->create([
            'role'  => 'penyedia',
            'name'  => 'PT Nusantara Tech',
            'email' => 'hr@nusantaratech.test',
        ]);

        PenyediaProfileFactory::new()->create([
            'user_id'         => $user->id,
            'nama_organisasi' => 'PT Nusantara Tech',
            'bidang_usaha'    => 'Teknologi Informasi',
            'kota'            => 'Bandung',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/penyedia/profile');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'hr@nusantaratech.test')
            ->assertJsonPath('data.nama_organisasi', 'PT Nusantara Tech')
            ->assertJsonPath('data.bidang_usaha', 'Teknologi Informasi')
            ->assertJsonPath('data.kota', 'Bandung');

        $this->assertNotEmpty($response->json('data.updated_at_formatted'));
    }

    public function test_penyedia_dapat_memperbarui_profil_dan_sinkron_ke_nama_user(): void
    {
        $user = User::factory()->create([
            'role' => 'penyedia',
            'name' => 'PT Awal',
        ]);

        PenyediaProfileFactory::new()->minimal()->create([
            'user_id'         => $user->id,
            'nama_organisasi' => 'PT Awal',
        ]);

        $payload = [
            'nama_organisasi' => 'PT Maju Bersama',
            'bidang_usaha'    => 'Software Engineering',
            'kontak'          => '081234567890',
            'website'         => 'https://majubersama.id',
            'kota'            => 'Bandung',
            'alamat'          => 'Jl. Braga No. 10',
            'deskripsi'       => 'Mitra teknologi kampus.',
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/penyedia/profile', $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama_organisasi', 'PT Maju Bersama')
            ->assertJsonPath('data.kota', 'Bandung');

        $this->assertDatabaseHas('users', [
            'id'   => $user->id,
            'name' => 'PT Maju Bersama',
        ]);

        $this->assertDatabaseHas('penyedia_profiles', [
            'user_id'         => $user->id,
            'nama_organisasi' => 'PT Maju Bersama',
            'kota'            => 'Bandung',
            'website'         => 'https://majubersama.id',
        ]);
    }

    public function test_validasi_backend_menolak_nama_kosong_url_salah_dan_deskripsi_berlebih(): void
    {
        $profil = PenyediaProfileFactory::new()->create();

        $response = $this->actingAs($profil->user, 'sanctum')
            ->putJson('/api/penyedia/profile', [
                'nama_organisasi' => '     ',
                'website'         => 'bukan-url',
                'deskripsi'       => str_repeat('a', 2001),
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nama_organisasi', 'website', 'deskripsi']);
    }

    public function test_penyedia_dapat_mengunggah_mengganti_dan_menghapus_logo(): void
    {
        Storage::fake('public');

        $profil = PenyediaProfileFactory::new()->create(['logo_path' => null]);

        $filePertama = UploadedFile::fake()->image('logo1.png', 120, 120);

        $upload1 = $this->actingAs($profil->user, 'sanctum')
            ->postJson('/api/penyedia/profile/logo', ['logo' => $filePertama]);

        $upload1->assertOk()->assertJsonPath('success', true);
        $path1 = $upload1->json('data.logo_path');
        $this->assertNotNull($path1);
        Storage::disk('public')->assertExists($path1);

        // Penggantian dengan dimensi tidak valid gagal, namun logo lama tetap aman tersedia
        $fileTerlaluKecil = UploadedFile::fake()->image('kecil.png', 32, 32);
        $this->actingAs($profil->user, 'sanctum')
            ->postJson('/api/penyedia/profile/logo', ['logo' => $fileTerlaluKecil])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['logo']);

        $this->assertSame($path1, $profil->fresh()->logo_path);
        Storage::disk('public')->assertExists($path1);

        // Ganti dengan logo valid baru -> logo baru tersimpan & logo lama terhapus
        $fileKedua = UploadedFile::fake()->image('logo2.png', 200, 200);
        $upload2 = $this->actingAs($profil->user, 'sanctum')
            ->postJson('/api/penyedia/profile/logo', ['logo' => $fileKedua]);

        $upload2->assertOk()->assertJsonPath('success', true);
        $path2 = $upload2->json('data.logo_path');
        $this->assertNotSame($path1, $path2);
        Storage::disk('public')->assertMissing($path1);
        Storage::disk('public')->assertExists($path2);

        // Hapus logo
        $delete = $this->actingAs($profil->user, 'sanctum')
            ->deleteJson('/api/penyedia/profile/logo');

        $delete->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.logo_path', null);

        Storage::disk('public')->assertMissing($path2);

        // Hapus lagi saat sudah kosong mengembalikan 404
        $this->actingAs($profil->user, 'sanctum')
            ->deleteJson('/api/penyedia/profile/logo')
            ->assertStatus(404);
    }

    public function test_unggah_logo_ditolak_jika_bukan_gambar_atau_melebihi_2mb(): void
    {
        Storage::fake('public');

        $profil = PenyediaProfileFactory::new()->create();

        // Format non-gambar
        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->actingAs($profil->user, 'sanctum')
            ->postJson('/api/penyedia/profile/logo', ['logo' => $pdfFile])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['logo']);

        // Ukuran > 2 MB (2049 KB)
        $oversizedPng = UploadedFile::fake()->createWithContent(
            'besar.png',
            base64_decode(self::TINY_PNG_BASE64) . str_repeat("\0", 2050 * 1024)
        );
        $this->actingAs($profil->user, 'sanctum')
            ->postJson('/api/penyedia/profile/logo', ['logo' => $oversizedPng])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['logo']);
    }

    public function test_mahasiswa_dan_tamu_tidak_dapat_mengakses_endpoint_profil_penyedia(): void
    {
        $this->getJson('/api/penyedia/profile')->assertUnauthorized();

        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);
        $this->actingAs($mahasiswa, 'sanctum')
            ->getJson('/api/penyedia/profile')
            ->assertForbidden();
    }

    public function test_data_profil_tidak_tertukar_antar_akun_penyedia(): void
    {
        $profilA = PenyediaProfileFactory::new()->terverifikasi()->create([
            'nama_organisasi' => 'PT Mitra Alpha',
            'bidang_usaha'    => 'Fintech',
            'kota'            => 'Bandung',
        ]);

        $profilB = PenyediaProfileFactory::new()->create([
            'nama_organisasi' => 'PT Mitra Beta',
            'bidang_usaha'    => 'Edutech',
            'kota'            => 'Surabaya',
        ]);

        $this->actingAs($profilA->user, 'sanctum')
            ->getJson('/api/penyedia/profile')
            ->assertOk()
            ->assertJsonPath('data.nama_organisasi', 'PT Mitra Alpha')
            ->assertJsonPath('data.bidang_usaha', 'Fintech')
            ->assertJsonPath('data.kota', 'Bandung')
            ->assertJsonPath('data.verifikasi.status', 'verified')
            ->assertJsonPath('data.verifikasi.label', 'Terverifikasi');

        $this->actingAs($profilB->user, 'sanctum')
            ->getJson('/api/penyedia/profile')
            ->assertOk()
            ->assertJsonPath('data.nama_organisasi', 'PT Mitra Beta')
            ->assertJsonPath('data.bidang_usaha', 'Edutech')
            ->assertJsonPath('data.kota', 'Surabaya')
            ->assertJsonPath('data.verifikasi.status', 'pending')
            ->assertJsonPath('data.verifikasi.label', 'Menunggu Verifikasi');
    }

    public function test_status_verifikasi_belum_diverifikasi_dan_ditolak_terbaca_sesuai_database(): void
    {
        $unverified = PenyediaProfileFactory::new()->create([
            'status_verifikasi' => 'unverified',
        ]);

        $this->actingAs($unverified->user, 'sanctum')
            ->getJson('/api/penyedia/profile')
            ->assertOk()
            ->assertJsonPath('data.verifikasi.status', 'unverified')
            ->assertJsonPath('data.verifikasi.label', 'Belum Diverifikasi')
            ->assertJsonPath('data.verifikasi.is_verified', false);

        $rejected = PenyediaProfileFactory::new()->create([
            'status_verifikasi'  => 'rejected',
            'catatan_verifikasi' => 'Mohon lengkapi alamat dan website resmi.',
        ]);

        $this->actingAs($rejected->user, 'sanctum')
            ->getJson('/api/penyedia/profile')
            ->assertOk()
            ->assertJsonPath('data.verifikasi.status', 'rejected')
            ->assertJsonPath('data.verifikasi.label', 'Perlu Perbaikan Verifikasi')
            ->assertJsonPath('data.verifikasi.catatan', 'Mohon lengkapi alamat dan website resmi.');
    }

    public function test_logo_hilang_di_storage_fallback_ke_logo_default_dan_kelengkapan_akurat(): void
    {
        Storage::fake('public');

        // Simulasikan logo_path tercatat di DB tetapi file fisiknya tidak ada
        $profil = PenyediaProfileFactory::new()->minimal()->create([
            'nama_organisasi' => 'PT Baru Daftar',
            'logo_path'       => 'logo/file_hilang.png',
        ]);

        $this->assertNull($profil->logo_url);
        $this->assertStringContainsString('images/kerjakita-icon.png', $profil->displayLogoUrl());

        $response = $this->actingAs($profil->user, 'sanctum')
            ->getJson('/api/penyedia/profile');

        $response->assertOk()
            ->assertJsonPath('data.logo_url', null)
            ->assertJsonPath('data.kelengkapan.filled', 1)
            ->assertJsonPath('data.kelengkapan.total', 8)
            ->assertJsonPath('data.kelengkapan.percentage', 13)
            ->assertJsonPath('data.kelengkapan.is_empty', true);
    }

    public function test_endpoint_lowongan_mahasiswa_menyertakan_identitas_dan_logo_url_mitra_secara_konsisten(): void
    {
        Storage::fake('public');

        $logoPath = 'logo/mitra_valid.png';
        Storage::disk('public')->put($logoPath, base64_decode(self::TINY_PNG_BASE64));

        $profil = PenyediaProfileFactory::new()->terverifikasi()->denganLogo($logoPath)->create([
            'nama_organisasi' => 'PT Konsisten Jaya',
            'bidang_usaha'    => 'Cloud Computing',
            'kota'            => 'Yogyakarta',
            'deskripsi'       => 'Penyedia layanan cloud untuk kampus.',
        ]);

        $kategori = \App\Models\KategoriLowongan::factory()->bernama('Teknologi')->create();
        $lowongan = \App\Models\Lowongan::factory()->create([
            'penyedia_id'  => $profil->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Cloud Engineer Intern',
            'status_aktif' => true,
        ]);

        $mahasiswa = \Database\Factories\MahasiswaProfileFactory::new()->create();

        $this->actingAs($mahasiswa->user, 'sanctum')
            ->getJson('/api/mahasiswa/lowongan/' . $lowongan->id)
            ->assertOk()
            ->assertJsonPath('data.penyedia.nama_organisasi', 'PT Konsisten Jaya')
            ->assertJsonPath('data.penyedia.bidang_usaha', 'Cloud Computing')
            ->assertJsonPath('data.penyedia.kota', 'Yogyakarta')
            ->assertJsonPath('data.penyedia.deskripsi', 'Penyedia layanan cloud untuk kampus.')
            ->assertJsonPath('data.penyedia.logo_url', asset('storage/' . $logoPath));
    }
}
