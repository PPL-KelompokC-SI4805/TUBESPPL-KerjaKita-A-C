<?php

namespace Tests\Feature;

use App\Models\KategoriLowongan;
use App\Models\Lowongan;
use App\Models\LowonganTersimpan;
use App\Models\MahasiswaProfile;
use App\Models\PenyediaProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Feature Test end-to-end untuk PBI-22:
 * Sinkronisasi Preferensi Keahlian & Ketersediaan Waktu Profil ke Pencarian Lowongan
 * serta Validasi Kelengkapan Profil Wajib Sebelum Melamar.
 */
class ProfilSinkronisasiTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswaUser;
    protected MahasiswaProfile $mahasiswaProfile;
    protected PenyediaProfile $penyediaProfile;
    protected Lowongan $lowonganFrontend;
    protected Lowongan $lowonganFulltime;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $kategori = KategoriLowongan::create([
            'nama_kategori' => 'Software Engineering',
            'slug'          => 'software-engineering',
        ]);

        $penyediaUser = User::create([
            'name'     => 'PT Inovasi Kampus',
            'email'    => 'hr@inovasikampus.id',
            'password' => bcrypt('password123'),
            'role'     => 'penyedia',
        ]);

        $this->penyediaProfile = PenyediaProfile::create([
            'user_id'         => $penyediaUser->id,
            'nama_organisasi' => 'PT Inovasi Kampus',
            'bidang_usaha'    => 'Teknologi Informasi',
            'kota'            => 'Bandung',
        ]);

        $this->mahasiswaUser = User::create([
            'name'     => 'Renjiro Athaya',
            'email'    => 'renjiro@student.telkomuniversity.ac.id',
            'password' => bcrypt('password123'),
            'role'     => 'mahasiswa',
        ]);

        Storage::disk('public')->put('cv/cv_renjiro.pdf', '%PDF-1.4 dummy');

        $this->mahasiswaProfile = MahasiswaProfile::create([
            'user_id'            => $this->mahasiswaUser->id,
            'nama_lengkap'       => 'Renjiro Athaya',
            'nim'                => '102022400199',
            'universitas'        => 'Telkom University',
            'program_studi'      => 'Sistem Informasi',
            'keahlian'           => 'React, Tailwind, Laravel',
            'ketersediaan_waktu' => '20 jam/minggu',
            'cv_file_path'       => 'cv/cv_renjiro.pdf',
        ]);

        $this->lowonganFrontend = Lowongan::create([
            'penyedia_id'     => $this->penyediaProfile->id,
            'kategori_id'     => $kategori->id,
            'judul_posisi'    => 'Frontend Developer Intern',
            'jenis_pekerjaan' => 'magang',
            'tipe_lokasi'     => 'hybrid',
            'lokasi_kota'     => 'Bandung',
            'waktu_kerja'     => '15-20 Jam/Minggu',
            'deskripsi'       => 'Membangun antarmuka aplikasi web menggunakan React dan Tailwind CSS.',
            'persyaratan'     => 'Mahasiswa aktif, menguasai HTML, CSS, JavaScript.',
            'kompensasi'      => 'Rp 3.000.000 / bln',
            'status_aktif'    => true,
        ]);

        $this->lowonganFulltime = Lowongan::create([
            'penyedia_id'     => $this->penyediaProfile->id,
            'kategori_id'     => $kategori->id,
            'judul_posisi'    => 'Backend Laravel Engineer',
            'jenis_pekerjaan' => 'magang',
            'tipe_lokasi'     => 'onsite',
            'lokasi_kota'     => 'Jakarta',
            'waktu_kerja'     => 'Full time',
            'deskripsi'       => 'Mengembangkan REST API menggunakan Laravel.',
            'persyaratan'     => 'Menguasai PHP dan MySQL.',
            'kompensasi'      => 'Rp 4.500.000 / bln',
            'status_aktif'    => true,
        ]);
    }

    public function test_pencarian_lowongan_menampilkan_kecocokan_keahlian_dan_jam_kerja_sesuai(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/lowongan?keyword=Frontend');

        $response->assertOk()
            ->assertJsonPath('data.0.kecocokan_profil.keahlian.status', 'cocok')
            ->assertJsonPath('data.0.kecocokan_profil.keahlian.jumlah_cocok', 2)
            ->assertJsonPath('data.0.kecocokan_profil.keahlian.skill_cocok', ['React', 'Tailwind'])
            ->assertJsonPath('data.0.kecocokan_profil.waktu.cocok', true)
            ->assertJsonPath('data.0.kecocokan_profil.waktu.status', 'sesuai');
    }

    public function test_pencarian_lowongan_mendeteksi_jam_kerja_perlu_penyesuaian(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/lowongan?keyword=Backend');

        $response->assertOk()
            ->assertJsonPath('data.0.kecocokan_profil.keahlian.skill_cocok', ['Laravel'])
            ->assertJsonPath('data.0.kecocokan_profil.waktu.cocok', false)
            ->assertJsonPath('data.0.kecocokan_profil.waktu.status', 'perlu_penyesuaian');
    }

    public function test_detail_lowongan_dan_profil_menampilkan_status_kelengkapan_profil_wajib(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        // Profil lengkap
        $this->getJson('/api/mahasiswa/profile')
            ->assertOk()
            ->assertJsonPath('data.kelengkapan_profil_wajib.lengkap', true)
            ->assertJsonPath('data.kelengkapan_profil_wajib.persentase', 100);

        $this->getJson('/api/mahasiswa/lowongan/' . $this->lowonganFrontend->id)
            ->assertOk()
            ->assertJsonPath('data.kelengkapan_profil_wajib.lengkap', true);

        // Kosongkan keahlian & ketersediaan waktu
        $this->mahasiswaProfile->update([
            'keahlian'           => null,
            'ketersediaan_waktu' => null,
        ]);

        $detail = $this->getJson('/api/mahasiswa/lowongan/' . $this->lowonganFrontend->id);
        $detail->assertOk()
            ->assertJsonPath('data.kelengkapan_profil_wajib.lengkap', false);

        $keys = array_column($detail->json('data.kelengkapan_profil_wajib.kekurangan'), 'key');
        $this->assertContains('keahlian', $keys);
        $this->assertContains('ketersediaan_waktu', $keys);
    }

    public function test_lowongan_tersimpan_menyertakan_indikator_kecocokan_profil(): void
    {
        LowonganTersimpan::create([
            'mahasiswa_id'    => $this->mahasiswaProfile->id,
            'lowongan_id'     => $this->lowonganFrontend->id,
            'catatan_pribadi' => 'Cocok dengan skill React',
        ]);

        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/lowongan-tersimpan');

        $response->assertOk()
            ->assertJsonPath('data.0.lowongan.kecocokan_profil.keahlian.status', 'cocok')
            ->assertJsonPath('data.0.lowongan.kecocokan_profil.waktu.status', 'sesuai');
    }

    public function test_melamar_ditolak_jika_profil_wajib_belum_lengkap_dan_berhasil_setelah_dilengkapi(): void
    {
        $this->mahasiswaProfile->update([
            'nim'                => null,
            'keahlian'           => null,
            'ketersediaan_waktu' => null,
        ]);

        Sanctum::actingAs($this->mahasiswaUser);

        // Gagal melamar saat profil wajib belum lengkap
        $this->postJson('/api/mahasiswa/lamaran', [
            'lowongan_id'   => $this->lowonganFrontend->id,
            'surat_lamaran' => 'Saya tertarik bergabung.',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('profil');

        // Lengkapi profil lewat API F-05
        $this->putJson('/api/mahasiswa/profile', [
            'nim'                => '102022400199',
            'keahlian'           => 'React, Tailwind',
            'ketersediaan_waktu' => '20 jam/minggu',
        ])
            ->assertOk()
            ->assertJsonPath('data.kelengkapan_profil_wajib.lengkap', true);

        // Berhasil melamar setelah profil wajib lengkap
        $this->postJson('/api/mahasiswa/lamaran', [
            'lowongan_id'   => $this->lowonganFrontend->id,
            'surat_lamaran' => 'Saya tertarik bergabung.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status_lamaran', 'Terkirim');
    }
}
