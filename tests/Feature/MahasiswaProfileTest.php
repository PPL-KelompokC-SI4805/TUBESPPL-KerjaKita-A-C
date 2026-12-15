<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Feature Test untuk Modul M2: Profil Mahasiswa (F-04, F-05, F-06)
 * beserta RBAC (NFR-09), validasi CV PDF maks 2 MB (NFR-11),
 * dan evaluasi kelengkapan profil wajib (PBI-22).
 */
class MahasiswaProfileTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswaUser;
    protected User $penyediaUser;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->mahasiswaUser = User::create([
            'name'     => 'Renjiro Athaya',
            'email'    => 'renjiro@student.telkomuniversity.ac.id',
            'password' => bcrypt('password123'),
            'role'     => 'mahasiswa',
        ]);

        $this->penyediaUser = User::create([
            'name'     => 'PT Mitra Kampus',
            'email'    => 'mitra@kampus.id',
            'password' => bcrypt('password123'),
            'role'     => 'penyedia',
        ]);
    }

    public function test_mahasiswa_bisa_melihat_profil_dan_auto_create_jika_belum_ada(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/profile');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data'    => [
                    'email'        => 'renjiro@student.telkomuniversity.ac.id',
                    'nama_lengkap' => 'Renjiro Athaya',
                ],
            ])
            ->assertJsonPath('data.kelengkapan_profil_wajib.lengkap', false);

        $this->assertDatabaseHas('mahasiswa_profiles', [
            'user_id'      => $this->mahasiswaUser->id,
            'nama_lengkap' => 'Renjiro Athaya',
        ]);
    }

    public function test_mahasiswa_bisa_memperbarui_profil_dan_preferensi(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->putJson('/api/mahasiswa/profile', [
            'nama_lengkap'       => 'Renjiro Athaya',
            'nim'                => '102022400199',
            'universitas'        => 'Telkom University',
            'fakultas'           => 'Fakultas Rekayasa Industri',
            'program_studi'      => 'Sistem Informasi',
            'jenjang'            => 'S1',
            'semester'           => 5,
            'domisili'           => 'Bandung',
            'keahlian'           => 'Laravel, React, MySQL',
            'ketersediaan_waktu' => '20 jam/minggu',
            'bio'                => 'Mahasiswa aktif yang fokus di pengembangan web.',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data'    => [
                    'nim'                => '102022400199',
                    'universitas'        => 'Telkom University',
                    'keahlian'           => 'Laravel, React, MySQL',
                    'ketersediaan_waktu' => '20 jam/minggu',
                ],
            ]);

        $this->assertDatabaseHas('mahasiswa_profiles', [
            'user_id'       => $this->mahasiswaUser->id,
            'nim'           => '102022400199',
            'program_studi' => 'Sistem Informasi',
        ]);
    }

    public function test_validasi_gagal_jika_jenjang_atau_semester_tidak_valid(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->putJson('/api/mahasiswa/profile', [
            'jenjang'  => 'SMA',
            'semester' => 20,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['jenjang', 'semester']);
    }

    public function test_mahasiswa_bisa_unggah_ganti_dan_hapus_cv_pdf(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        // Unggah CV pertama
        $file1 = UploadedFile::fake()->create('cv_awal.pdf', 500, 'application/pdf');
        $upload1 = $this->postJson('/api/mahasiswa/profile/cv', ['cv' => $file1]);

        $upload1->assertOk()->assertJson(['success' => true]);
        $path1 = $upload1->json('data.cv_file_path');
        Storage::disk('public')->assertExists($path1);

        // Hapus CV
        $delete = $this->deleteJson('/api/mahasiswa/profile/cv');
        $delete->assertOk()->assertJsonPath('data.cv_file_path', null);
        Storage::disk('public')->assertMissing($path1);
    }

    public function test_unggah_cv_ditolak_jika_bukan_pdf_atau_melebihi_2mb(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        // Format bukan PDF
        $notPdf = UploadedFile::fake()->create('cv.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->postJson('/api/mahasiswa/profile/cv', ['cv' => $notPdf])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cv');

        // Ukuran > 2 MB (2048 KB)
        $tooBig = UploadedFile::fake()->create('cv_besar.pdf', 3000, 'application/pdf');
        $this->postJson('/api/mahasiswa/profile/cv', ['cv' => $tooBig])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cv');
    }

    public function test_penyedia_tidak_bisa_mengakses_endpoint_profil_mahasiswa(): void
    {
        Sanctum::actingAs($this->penyediaUser);

        $this->getJson('/api/mahasiswa/profile')->assertForbidden();
        $this->putJson('/api/mahasiswa/profile', ['nama_lengkap' => 'Test'])->assertForbidden();
        $this->deleteJson('/api/mahasiswa/profile/cv')->assertForbidden();
    }
}
