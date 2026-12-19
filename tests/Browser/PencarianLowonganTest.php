<?php

namespace Tests\Browser;

use App\Models\KategoriLowongan;
use App\Models\Lowongan;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Automated E2E Testing (Laravel Dusk) - Modul M5: Pencarian & Filter Lowongan (PBI-13 & PBI-14).
 *
 * Test Strategy (Black-Box E2E, Equivalence Partitioning & Boundary Conditions):
 * 1. Access Control / RBAC Partitioning:
 *    - Unauthenticated guest -> diarahkan ke halaman login (/login).
 *    - Role non-mahasiswa (penyedia) -> diarahkan kembali ke /dashboard dengan pesan error.
 *    - Role mahasiswa -> dapat mengakses halaman /mahasiswa/lowongan.
 * 2. Active vs Closed Lowongan Boundary:
 *    - Lowongan dengan status_aktif = true tampil pada daftar & panel detail.
 *    - Lowongan dengan status_aktif = false (ditutup) tidak boleh muncul di daftar mahasiswa.
 * 3. Search & Multi-Filter Partitioning:
 *    - Kata kunci cocok -> hanya menampilkan lowongan sesuai judul/mitra.
 *    - Kata kunci tidak cocok (empty boundary) -> menampilkan pesan kosong tanpa error.
 *    - Kombinasi filter kategori, tipe pekerjaan, mode kerja, dan aksi Reset Semua Filter.
 * 4. Bookmark / Save Integration (PBI-13 -> PBI-15):
 *    - Menyimpan lowongan dengan catatan pribadi via modal dan memverifikasi persistensi di DB.
 */
class PencarianLowonganTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function buatMahasiswaLengkap(): MahasiswaProfile
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Hadi Mahasiswa',
        ]);

        return MahasiswaProfileFactory::new()->lengkap()->create([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Hadi Mahasiswa',
        ]);
    }

    public function test_tamu_dan_penyedia_tidak_dapat_mengakses_halaman_pencarian_lowongan(): void
    {
        $penyedia = PenyediaProfileFactory::new()->create();

        $this->browse(function (Browser $browser) use ($penyedia) {
            // 1. Tamu diarahkan ke login
            $browser->logout()
                ->visit('/mahasiswa/lowongan')
                ->waitForRoute('login')
                ->assertRouteIs('login');

            // 2. Penyedia diarahkan ke dashboard (RBAC)
            $browser->loginAs($penyedia->user)
                ->visit('/mahasiswa/lowongan')
                ->waitForRoute('dashboard')
                ->assertRouteIs('dashboard')
                ->assertSee('Halaman ini khusus untuk peran mahasiswa.');
        });
    }

    public function test_mahasiswa_melihat_daftar_lowongan_aktif_dan_detail_tanpa_lowongan_ditutup(): void
    {
        $mhs = $this->buatMahasiswaLengkap();
        $kategori = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Teknologi Maju Nusantara']);

        Lowongan::factory()->magang()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Frontend Developer Intern',
            'tipe_lokasi'  => 'hybrid',
            'lokasi_kota'  => 'Jakarta Selatan',
            'status_aktif' => true,
        ]);

        Lowongan::factory()->ditutup()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Lowongan Lama Sudah Ditutup',
        ]);

        $this->browse(function (Browser $browser) use ($mhs) {
            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan')
                ->waitForText('Frontend Developer Intern', 10)
                ->assertSee('PT Teknologi Maju Nusantara')
                ->assertSeeIn('#detailJobTitle', 'Frontend Developer Intern')
                ->assertDontSee('Lowongan Lama Sudah Ditutup');
        });
    }

    public function test_mahasiswa_dapat_mencari_lowongan_dan_melihat_empty_state_saat_tidak_cocok(): void
    {
        $mhs = $this->buatMahasiswaLengkap();
        $kategoriSoft = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $kategoriDesign = KategoriLowongan::factory()->bernama('UI/UX Design')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Inovasi Digital']);

        Lowongan::factory()->magang()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategoriSoft->id,
            'judul_posisi' => 'Frontend React Intern',
            'status_aktif' => true,
        ]);

        Lowongan::factory()->paruhWaktu()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategoriDesign->id,
            'judul_posisi' => 'UI/UX Designer Part-time',
            'status_aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($mhs) {
            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan')
                ->waitForText('Frontend React Intern', 10)
                // Partition 1: Kata kunci cocok
                ->type('#searchInput', 'Frontend')
                ->press('Cari Peluang')
                ->waitUntilMissingText('UI/UX Designer Part-time', 10)
                ->assertSee('Frontend React Intern')
                ->assertDontSee('UI/UX Designer Part-time')
                // Partition 2 (Boundary): Kata kunci tidak ditemukan
                ->clear('#searchInput')
                ->type('#searchInput', 'PosisiTidakAdaXYZ999')
                ->press('Cari Peluang')
                ->waitUntilMissingText('Frontend React Intern', 10)
                ->assertSee('Tidak ada lowongan yang sesuai');
        });
    }

    public function test_mahasiswa_dapat_memfilter_lowongan_berdasarkan_tipe_mode_dan_reset(): void
    {
        $mhs = $this->buatMahasiswaLengkap();
        $kategoriSoft = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $kategoriDesign = KategoriLowongan::factory()->bernama('UI/UX Design')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'Nusantara Kreatif']);

        Lowongan::factory()->magang()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategoriSoft->id,
            'judul_posisi' => 'Backend Laravel Intern',
            'tipe_lokasi'  => 'hybrid',
            'status_aktif' => true,
        ]);

        Lowongan::factory()->freelance()->remote()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategoriDesign->id,
            'judul_posisi' => 'UI Designer Remote Freelance',
            'status_aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($mhs) {
            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan')
                ->waitForText('Backend Laravel Intern', 10)
                ->assertSee('UI Designer Remote Freelance')
                // Filter kombinasi tipe freelance + mode remote
                ->select('#jenisPekerjaanFilter', 'freelance')
                ->select('#tipeLokasiFilter', 'remote')
                ->waitUntilMissingText('Backend Laravel Intern', 10)
                ->assertSee('UI Designer Remote Freelance')
                ->assertDontSee('Backend Laravel Intern')
                // Reset Semua Filter -> seluruh lowongan aktif muncul kembali
                ->press('Reset Semua Filter')
                ->waitForText('Backend Laravel Intern', 10)
                ->assertSee('UI Designer Remote Freelance');
        });
    }

    public function test_mahasiswa_dapat_menyimpan_lowongan_dengan_catatan_dari_halaman_pencarian(): void
    {
        $mhs = $this->buatMahasiswaLengkap();
        $kategori = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Maju Bersama']);

        $job = Lowongan::factory()->magang()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Fullstack Developer Intern',
            'status_aktif' => true,
        ]);

        $catatan = 'Siapkan portofolio Laravel dan Tailwind sebelum melamar.';

        $this->browse(function (Browser $browser) use ($mhs, $catatan) {
            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan')
                ->waitForText('Fullstack Developer Intern', 10)
                ->click('#btnToggleSaveDetail')
                ->waitFor('#saveNoteModal:not(.hidden)', 5)
                ->type('#modalCatatanPribadi', $catatan)
                ->click('#btnSubmitSaveModal')
                ->waitForText('Tersimpan (Catatan)', 10)
                ->assertSeeIn('#savedNoteBannerText', $catatan);
        });

        $this->assertDatabaseHas('lowongan_tersimpan', [
            'mahasiswa_id'    => $mhs->id,
            'lowongan_id'     => $job->id,
            'catatan_pribadi' => $catatan,
        ]);
    }
}
