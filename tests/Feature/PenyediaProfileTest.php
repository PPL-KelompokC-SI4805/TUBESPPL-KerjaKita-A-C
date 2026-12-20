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
                'nama_organisasi' => '',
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

        $filePertama = UploadedFile::fake()->createWithContent(
            'logo1.png',
            base64_decode(self::TINY_PNG_BASE64)
        );

        $upload1 = $this->actingAs($profil->user, 'sanctum')
            ->postJson('/api/penyedia/profile/logo', ['logo' => $filePertama]);

        $upload1->assertOk()->assertJsonPath('success', true);
        $path1 = $upload1->json('data.logo_path');
        $this->assertNotNull($path1);
        Storage::disk('public')->assertExists($path1);

        // Hapus logo
        $delete = $this->actingAs($profil->user, 'sanctum')
            ->deleteJson('/api/penyedia/profile/logo');

        $delete->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.logo_path', null);

        Storage::disk('public')->assertMissing($path1);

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
}
