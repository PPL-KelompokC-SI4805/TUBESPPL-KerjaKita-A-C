<?php

namespace Tests\Feature;

use App\Models\KategoriLowongan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\MahasiswaProfile;
use App\Models\PenyediaProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LowonganTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswaUser;
    protected MahasiswaProfile $mahasiswaProfile;
    protected User $penyediaUser;
    protected PenyediaProfile $penyediaProfile;
    protected KategoriLowongan $kategoriSoftware;
    protected KategoriLowongan $kategoriDesign;
    protected Lowongan $activeJob1;
    protected Lowongan $activeJob2;
    protected Lowongan $closedJob;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Kategori
        $this->kategoriSoftware = KategoriLowongan::create([
            'nama_kategori' => 'Software & Data',
            'slug'          => 'software-data',
        ]);

        $this->kategoriDesign = KategoriLowongan::create([
            'nama_kategori' => 'UI/UX Design',
            'slug'          => 'ui-ux-design',
        ]);

        // 2. Setup Mitra Penyedia
        $this->penyediaUser = User::create([
            'name'     => 'PT Teknologi Maju Nusantara',
            'email'    => 'mitra@tekmaju.com',
            'password' => bcrypt('password123'),
            'role'     => 'penyedia',
        ]);

        $this->penyediaProfile = PenyediaProfile::create([
            'user_id'         => $this->penyediaUser->id,
            'nama_organisasi' => 'PT Teknologi Maju Nusantara',
            'bidang_usaha'    => 'Perangkat Lunak',
            'alamat'          => 'Jakarta Selatan',
            'kota'            => 'Jakarta Selatan',
        ]);

        // 3. Setup Mahasiswa
        $this->mahasiswaUser = User::create([
            'name'     => 'Ilham Ramadhan',
            'email'    => 'ilham@mahasiswa.ac.id',
            'password' => bcrypt('password123'),
            'role'     => 'mahasiswa',
        ]);

        $this->mahasiswaProfile = MahasiswaProfile::create([
            'user_id'      => $this->mahasiswaUser->id,
            'nama_lengkap' => 'Ilham Ramadhan',
            'nim'          => '102022400320',
            'universitas'  => 'Telkom University',
        ]);

        // 4. Setup Lowongan (Aktif & Tutup)
        $this->activeJob1 = Lowongan::create([
            'penyedia_id'     => $this->penyediaProfile->id,
            'kategori_id'     => $this->kategoriSoftware->id,
            'judul_posisi'    => 'Frontend Developer Intern',
            'jenis_pekerjaan' => 'magang',
            'tipe_lokasi'     => 'hybrid',
            'lokasi_kota'     => 'Jakarta Selatan',
            'waktu_kerja'     => '15-20 Jam/Minggu',
            'deskripsi'       => 'Pengembangan web dengan React.js',
            'persyaratan'     => 'Mahasiswa aktif semester 5',
            'kompensasi'      => 'Rp 3.500.000 / bln',
            'status_aktif'    => 1,
        ]);

        $this->activeJob2 = Lowongan::create([
            'penyedia_id'     => $this->penyediaProfile->id,
            'kategori_id'     => $this->kategoriDesign->id,
            'judul_posisi'    => 'UI/UX Designer Part-time',
            'jenis_pekerjaan' => 'paruh_waktu',
            'tipe_lokasi'     => 'remote',
            'lokasi_kota'     => 'Bandung',
            'waktu_kerja'     => '20 Jam/Minggu',
            'deskripsi'       => 'Merancang UI aplikasi fintech',
            'persyaratan'     => 'Mahir Figma',
            'kompensasi'      => 'Rp 2.800.000 / bln',
            'status_aktif'    => 1,
        ]);

        $this->closedJob = Lowongan::create([
            'penyedia_id'     => $this->penyediaProfile->id,
            'kategori_id'     => $this->kategoriSoftware->id,
            'judul_posisi'    => 'Backend Golang Intern (Tutup)',
            'jenis_pekerjaan' => 'magang',
            'tipe_lokasi'     => 'onsite',
            'lokasi_kota'     => 'Jakarta Selatan',
            'waktu_kerja'     => 'Full time',
            'deskripsi'       => 'Lowongan sudah ditutup',
            'status_aktif'    => 0, // Ditutup sesuai S8
        ]);
    }

    /**
     * F-13: Mahasiswa dapat melihat daftar lowongan aktif via REST API.
     * Lowongan yang ditutup tidak boleh tampil di daftar mahasiswa.
     */
    public function test_mahasiswa_can_view_active_lowongan_list(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/lowongan');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(2, 'data'); // Hanya 2 lowongan aktif yang tampil, 1 ditutup

        $titles = collect($response->json('data'))->pluck('judul_posisi');
        $this->assertTrue($titles->contains('Frontend Developer Intern'));
        $this->assertTrue($titles->contains('UI/UX Designer Part-time'));
        $this->assertFalse($titles->contains('Backend Golang Intern (Tutup)'));
    }

    /**
     * F-14 / FR-09: Mahasiswa dapat mencari lowongan berdasarkan kata kunci.
     */
    public function test_mahasiswa_can_search_lowongan_by_keyword(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        // Cari berdasarkan judul posisi
        $response = $this->getJson('/api/mahasiswa/lowongan?keyword=Frontend');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
        $this->assertEquals('Frontend Developer Intern', $response->json('data.0.judul_posisi'));

        // Cari berdasarkan nama penyedia
        $responseMitra = $this->getJson('/api/mahasiswa/lowongan?keyword=Maju+Nusantara');
        $responseMitra->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, count($responseMitra->json('data')));
    }

    /**
     * F-14 / FR-10: Mahasiswa dapat memfilter lowongan berdasarkan kategori.
     */
    public function test_mahasiswa_can_filter_lowongan_by_kategori(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/lowongan?kategori_slug=ui-ux-design');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
        $this->assertEquals('UI/UX Designer Part-time', $response->json('data.0.judul_posisi'));
    }

    /**
     * F-14 / FR-10: Mahasiswa dapat memfilter lowongan berdasarkan jenis pekerjaan dan tipe lokasi.
     */
    public function test_mahasiswa_can_filter_lowongan_by_jenis_and_tipe_lokasi(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/lowongan?jenis_pekerjaan=magang&tipe_lokasi=hybrid');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
        $this->assertEquals('Frontend Developer Intern', $response->json('data.0.judul_posisi'));
    }

    /**
     * F-13 / FR-11: Mahasiswa dapat melihat rincian detail lengkap lowongan.
     */
    public function test_mahasiswa_can_view_lowongan_detail(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/lowongan/' . $this->activeJob1->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id'           => $this->activeJob1->id,
                    'judul_posisi' => 'Frontend Developer Intern',
                    'tipe_lokasi'  => 'hybrid',
                    'lokasi_kota'  => 'Jakarta Selatan',
                    'kompensasi'   => 'Rp 3.500.000 / bln',
                ],
            ]);
    }

    /**
     * Akses halaman web Blade pencarian lowongan.
     */
    public function test_mahasiswa_can_access_web_view_lowongan(): void
    {
        $response = $this->actingAs($this->mahasiswaUser)->get('/mahasiswa/lowongan');
        $response->assertStatus(200);
        $response->assertSee('Peluang Karir Terbuka');
    }

    /**
     * Pengguna tanpa autentikasi tidak dapat mengakses API lowongan.
     */
    public function test_unauthenticated_user_cannot_access_lowongan_api(): void
    {
        $response = $this->getJson('/api/mahasiswa/lowongan');
        $response->assertStatus(401);
    }

    /**
     * PBI-22: Daftar lowongan menyertakan indikator kecocokan keahlian & waktu kerja profil mahasiswa.
     */
    public function test_daftar_lowongan_menyertakan_indikator_kecocokan_profil(): void
    {
        $this->mahasiswaProfile->update([
            'keahlian'           => 'React, Figma',
            'ketersediaan_waktu' => '20 Jam/Minggu',
        ]);

        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/lowongan?keyword=Frontend');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.kecocokan_profil.keahlian.jumlah_cocok', 1)
            ->assertJsonPath('data.0.kecocokan_profil.keahlian.skill_cocok', ['React'])
            ->assertJsonPath('data.0.kecocokan_profil.waktu.cocok', true)
            ->assertJsonPath('data.0.kecocokan_profil.waktu.status', 'sesuai');
    }

    /**
     * PBI-22: Detail lowongan menyertakan indikator kecocokan dan status kelengkapan profil wajib.
     */
    public function test_detail_lowongan_menyertakan_kecocokan_dan_status_kelengkapan_profil_wajib(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $response = $this->getJson('/api/mahasiswa/lowongan/' . $this->activeJob1->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.kecocokan_profil.keahlian.status', 'belum_diisi')
            ->assertJsonPath('data.kecocokan_profil.waktu.status', 'belum_diisi')
            ->assertJsonPath('data.kelengkapan_profil_wajib.lengkap', false);

        $kekuranganKeys = array_column($response->json('data.kelengkapan_profil_wajib.kekurangan'), 'key');
        $this->assertContains('program_studi', $kekuranganKeys);
        $this->assertContains('keahlian', $kekuranganKeys);
        $this->assertContains('ketersediaan_waktu', $kekuranganKeys);
        $this->assertContains('cv_file_path', $kekuranganKeys);
    }

    /**
     * M5: Mahasiswa dapat mengambil daftar kategori aktif dan memfilter berdasarkan waktu kerja.
     */
    public function test_mahasiswa_can_fetch_categories_and_filter_by_waktu_kerja(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        $catResponse = $this->getJson('/api/mahasiswa/lowongan/categories');
        $catResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        $categories = collect($catResponse->json('data'))->keyBy('slug');
        $this->assertEquals(1, $categories['software-data']['lowongan_count']);
        $this->assertEquals(1, $categories['ui-ux-design']['lowongan_count']);

        $filterResponse = $this->getJson('/api/mahasiswa/lowongan?waktu_kerja=15-20');
        $filterResponse->assertStatus(200)
            ->assertJsonCount(1, 'data');
        $this->assertEquals('Frontend Developer Intern', $filterResponse->json('data.0.judul_posisi'));
    }

    /**
     * M5 / PBI-25: Status sudah_dilamar pada detail lowongan mengecualikan lamaran berstatus Dibatalkan.
     */
    public function test_lowongan_sudah_dilamar_excludes_cancelled_lamaran(): void
    {
        Sanctum::actingAs($this->mahasiswaUser);

        Lamaran::create([
            'lowongan_id'      => $this->activeJob1->id,
            'mahasiswa_id'     => $this->mahasiswaProfile->id,
            'surat_lamaran'    => 'Lamaran dibatalkan',
            'cv_snapshot_path' => null,
            'status_lamaran'   => Lamaran::STATUS_DIBATALKAN,
        ]);

        Lamaran::create([
            'lowongan_id'      => $this->activeJob2->id,
            'mahasiswa_id'     => $this->mahasiswaProfile->id,
            'surat_lamaran'    => 'Lamaran aktif terkirim',
            'cv_snapshot_path' => 'lamaran_cv/sample.pdf',
            'status_lamaran'   => Lamaran::STATUS_TERKIRIM,
        ]);

        $resCancelled = $this->getJson('/api/mahasiswa/lowongan/' . $this->activeJob1->id);
        $resCancelled->assertStatus(200)
            ->assertJsonPath('data.sudah_dilamar', false);

        $resActive = $this->getJson('/api/mahasiswa/lowongan/' . $this->activeJob2->id);
        $resActive->assertStatus(200)
            ->assertJsonPath('data.sudah_dilamar', true);
    }

    public function test_dashboard_mahasiswa_menampilkan_lowongan_aktif_terbaru(): void
    {
        $this->actingAs($this->mahasiswaUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Lowongan Terbaru')
            ->assertSee('Frontend Developer Intern')
            ->assertSee('UI/UX Designer Part-time')
            ->assertSee('PT Teknologi Maju Nusantara')
            ->assertDontSee('Backend Golang Intern (Tutup)');
    }

    public function test_endpoint_lowongan_terbaru_dashboard_mengembalikan_maksimal_5_lowongan_aktif_terbaru(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            Lowongan::create([
                'penyedia_id'               => $this->penyediaProfile->id,
                'kategori_id'               => $this->kategoriSoftware->id,
                'judul_posisi'              => "Lowongan Baru {$i}",
                'jenis_pekerjaan'           => 'magang',
                'tipe_lokasi'               => 'remote',
                'lokasi_kota'               => 'Bandung',
                'deskripsi'                 => 'Deskripsi singkat',
                'tanggal_mulai_pendaftaran' => now()->toDateString(),
                'tanggal_deadline'          => now()->addDays(10)->toDateString(),
                'status_aktif'              => 1,
            ]);
        }

        // Lowongan kedaluwarsa tidak boleh ikut dikembalikan
        Lowongan::create([
            'penyedia_id'               => $this->penyediaProfile->id,
            'kategori_id'               => $this->kategoriSoftware->id,
            'judul_posisi'              => 'Lowongan Kedaluwarsa Dashboard',
            'jenis_pekerjaan'           => 'magang',
            'tipe_lokasi'               => 'onsite',
            'lokasi_kota'               => 'Jakarta',
            'deskripsi'                 => 'Sudah lewat deadline',
            'tanggal_mulai_pendaftaran' => now()->subDays(10)->toDateString(),
            'tanggal_deadline'          => now()->subDay()->toDateString(),
            'status_aktif'              => 1,
        ]);

        $response = $this->actingAs($this->mahasiswaUser)
            ->getJson('/mahasiswa/lowongan/terbaru?limit=5');

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonCount(5, 'data');

        $titles = collect($response->json('data'))->pluck('judul_posisi');
        $this->assertEquals('Lowongan Baru 4', $titles->first());
        $this->assertFalse($titles->contains('Lowongan Kedaluwarsa Dashboard'));
        $this->assertFalse($titles->contains('Backend Golang Intern (Tutup)'));
        $this->assertNotEmpty($response->json('data.0.detail_url'));
        $this->assertEquals('PT Teknologi Maju Nusantara', $response->json('data.0.penyedia.nama_organisasi'));
    }

    public function test_penyedia_tidak_dapat_mengakses_endpoint_lowongan_terbaru_mahasiswa(): void
    {
        $this->actingAs($this->penyediaUser)
            ->getJson('/mahasiswa/lowongan/terbaru')
            ->assertForbidden();
    }

    public function test_lowongan_belum_dibuka_ditandai_berbeda_pada_daftar_detail_dashboard_dan_simpanan(): void
    {
        $mahasiswaProfile = \App\Models\MahasiswaProfile::firstOrCreate([
            'user_id' => $this->mahasiswaUser->id,
        ]);

        $lowonganBelumDibuka = \App\Models\Lowongan::factory()->create([
            'penyedia_id'               => $this->penyediaProfile->id,
            'kategori_id'               => $this->kategoriSoftware->id,
            'judul_posisi'              => 'Security Engineer Intern (Belum Dibuka)',
            'tanggal_mulai_pendaftaran' => now()->addDays(5)->toDateString(),
            'tanggal_deadline'          => now()->addDays(30)->toDateString(),
            'status_aktif'              => true,
        ]);

        $lowonganSedangDibuka = \App\Models\Lowongan::factory()->create([
            'penyedia_id'               => $this->penyediaProfile->id,
            'kategori_id'               => $this->kategoriSoftware->id,
            'judul_posisi'              => 'Product Engineer Intern (Sedang Dibuka)',
            'tanggal_mulai_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_deadline'          => now()->addDays(30)->toDateString(),
            'status_aktif'              => true,
        ]);

        \App\Models\LowonganTersimpan::create([
            'mahasiswa_id' => $mahasiswaProfile->id,
            'lowongan_id'  => $lowonganBelumDibuka->id,
        ]);

        \App\Models\LowonganTersimpan::create([
            'mahasiswa_id' => $mahasiswaProfile->id,
            'lowongan_id'  => $lowonganSedangDibuka->id,
        ]);

        // 1. Endpoint daftar eksplorasi mahasiswa
        $listResponse = $this->actingAs($this->mahasiswaUser, 'sanctum')
            ->getJson('/api/mahasiswa/lowongan');
        $listResponse->assertOk();

        $itemsById = collect($listResponse->json('data'))->keyBy('id');
        $this->assertTrue($itemsById[$lowonganBelumDibuka->id]['pendaftaran_belum_dibuka']);
        $this->assertSame('belum_dibuka', $itemsById[$lowonganBelumDibuka->id]['status_pendaftaran']);
        $this->assertFalse($itemsById[$lowonganSedangDibuka->id]['pendaftaran_belum_dibuka']);
        $this->assertSame('dibuka', $itemsById[$lowonganSedangDibuka->id]['status_pendaftaran']);

        // 2. Endpoint detail lowongan
        $this->actingAs($this->mahasiswaUser, 'sanctum')
            ->getJson("/api/mahasiswa/lowongan/{$lowonganBelumDibuka->id}")
            ->assertOk()
            ->assertJsonPath('data.pendaftaran_belum_dibuka', true)
            ->assertJsonPath('data.status_pendaftaran', 'belum_dibuka');

        // 3. Endpoint polling lowongan terbaru di dashboard
        $latestResponse = $this->actingAs($this->mahasiswaUser)
            ->getJson('/mahasiswa/lowongan/terbaru');
        $latestResponse->assertOk();

        $latestById = collect($latestResponse->json('data'))->keyBy('id');
        $this->assertTrue($latestById[$lowonganBelumDibuka->id]['pendaftaran_belum_dibuka']);
        $this->assertSame('belum_dibuka', $latestById[$lowonganBelumDibuka->id]['status_pendaftaran']);
        $this->assertFalse($latestById[$lowonganSedangDibuka->id]['pendaftaran_belum_dibuka']);
        $this->assertSame('dibuka', $latestById[$lowonganSedangDibuka->id]['status_pendaftaran']);

        // 4. Endpoint lowongan tersimpan
        $savedResponse = $this->actingAs($this->mahasiswaUser, 'sanctum')
            ->getJson('/api/mahasiswa/lowongan-tersimpan');
        $savedResponse->assertOk();

        $savedByLowonganId = collect($savedResponse->json('data'))->keyBy('lowongan_id');
        $this->assertFalse($savedByLowonganId[$lowonganBelumDibuka->id]['bisa_dilamar']);
        $this->assertSame('belum_dibuka', $savedByLowonganId[$lowonganBelumDibuka->id]['lowongan']['status_pendaftaran']);
        $this->assertTrue($savedByLowonganId[$lowonganSedangDibuka->id]['bisa_dilamar']);
        $this->assertSame('dibuka', $savedByLowonganId[$lowonganSedangDibuka->id]['lowongan']['status_pendaftaran']);

        // 5. Render SSR halaman dashboard mahasiswa
        $this->actingAs($this->mahasiswaUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Security Engineer Intern (Belum Dibuka)')
            ->assertSee('Product Engineer Intern (Sedang Dibuka)')
            ->assertSee('Belum Dibuka')
            ->assertSee('Pendaftaran Aktif');
    }
}
