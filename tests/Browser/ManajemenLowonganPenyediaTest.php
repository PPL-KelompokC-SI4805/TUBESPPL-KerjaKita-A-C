<?php

namespace Tests\Browser;

use App\Models\KategoriLowongan;
use App\Models\Lowongan;
use App\Models\User;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * SCRUM-14 (F-10, F-11, F-12): Tambah Lowongan, Membuat Daftar Lowongan, Ubah dan Hapus Lowongan.
 */
class ManajemenLowonganPenyediaTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function setInputNilai(Browser $browser, string $selector, string $nilai): void
    {
        $selectorJson = json_encode($selector);
        $nilaiJson = json_encode($nilai);

        $browser->script(
            "const el = document.querySelector({$selectorJson});"
            . "el.value = {$nilaiJson};"
            . "el.dispatchEvent(new Event('input', { bubbles: true }));"
            . "el.dispatchEvent(new Event('change', { bubbles: true }));"
        );
    }

    private function pilihHariKerja(Browser $browser, array $daftarHari): void
    {
        foreach ($daftarHari as $hari) {
            $hariJson = json_encode($hari);
            $browser->script(
                "document.querySelector('input[name=\"hari_kerja[]\"][value=' + {$hariJson} + ']')"
                . ".closest('label').click();"
            );
        }
    }

    // ───────── Daftar Lowongan & Detail (Membuat Daftar Lowongan) ─────────

    public function test_penyedia_melihat_empty_state_saat_belum_ada_lowongan(): void
    {
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Kosong']);

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->assertRouteIs('penyedia.lowongan.index')
                ->assertSee('Daftar Lowongan Saya')
                ->assertSee('Belum Ada Lowongan')
                ->assertSee('+ Buat Lowongan Pertama')
                ->clickLink('+ Buat Lowongan Pertama')
                ->waitForRoute('penyedia.lowongan.create')
                ->assertRouteIs('penyedia.lowongan.create');
        });
    }

    public function test_daftar_lowongan_hanya_menampilkan_lowongan_milik_penyedia_sendiri(): void
    {
        $kategori = KategoriLowongan::factory()->bernama('Teknologi Informasi')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Pemilik']);
        $penyediaLain = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Pesaing']);

        Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Backend Engineer Intern',
            'jenis_pekerjaan' => 'magang',
            'lokasi_kota' => 'Bandung',
            'status_aktif' => true,
        ]);

        Lowongan::factory()->ditutup()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'UI/UX Designer Freelance',
            'jenis_pekerjaan' => 'freelance',
            'lokasi_kota' => 'Jakarta',
        ]);

        Lowongan::factory()->create([
            'penyedia_id' => $penyediaLain->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Lowongan Milik Penyedia Lain',
        ]);

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->assertSee('Backend Engineer Intern')
                ->assertSee('UI/UX Designer Freelance')
                ->assertSee('Teknologi Informasi')
                ->assertSee('Bandung')
                ->assertSee('Aktif')
                ->assertSee('Ditutup')
                ->assertDontSee('Lowongan Milik Penyedia Lain');
        });
    }

    public function test_penyedia_tanpa_profil_dialihkan_ke_halaman_profil_saat_buka_daftar_lowongan(): void
    {
        $tanpaProfil = User::factory()->create(['role' => 'penyedia']);

        $this->browse(function (Browser $browser) use ($tanpaProfil) {
            $browser->loginAs($tanpaProfil)
                ->visit('/penyedia/lowongan')
                ->waitForRoute('penyedia.profil')
                ->assertRouteIs('penyedia.profil');
        });
    }

    public function test_penyedia_dapat_membuka_halaman_detail_lowongan_dan_kembali_ke_daftar(): void
    {
        $kategori = KategoriLowongan::factory()->bernama('Desain')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'Studio Desain']);

        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Product Designer Intern',
            'jenis_pekerjaan' => 'magang',
            'tipe_lokasi' => 'hybrid',
            'lokasi_kota' => 'Yogyakarta',
            'waktu_kerja' => 'Senin - Jumat, 09:00 - 17:00 WIB',
            'kompensasi' => 'Rp 2.500.000 / bulan',
            'deskripsi' => 'Merancang antarmuka dan alur pengguna aplikasi web.',
            'persyaratan' => 'Menguasai Figma dan dasar design system.',
            'status_aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($penyedia, $lowongan) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->clickLink('Detail')
                ->waitForRoute('penyedia.lowongan.show', ['id' => $lowongan->id])
                ->assertSee('DETAIL LOWONGAN')
                ->assertSee('Product Designer Intern')
                ->assertSee('Desain')
                ->assertSee('Hybrid')
                ->assertSee('Yogyakarta')
                ->assertSee('Senin - Jumat, 09:00 - 17:00 WIB')
                ->assertSee('Rp 2.500.000 / bulan')
                ->assertSee('Merancang antarmuka dan alur pengguna aplikasi web.')
                ->assertSee('Menguasai Figma dan dasar design system.')
                ->clickLink('Kembali ke Daftar')
                ->waitForRoute('penyedia.lowongan.index')
                ->assertRouteIs('penyedia.lowongan.index');
        });
    }

    public function test_penyedia_tidak_dapat_mengakses_detail_atau_edit_lowongan_penyedia_lain(): void
    {
        $penyedia = PenyediaProfileFactory::new()->create();
        $lowonganLain = Lowongan::factory()->create(['judul_posisi' => 'Rahasia Mitra Lain']);

        $this->browse(function (Browser $browser) use ($penyedia, $lowonganLain) {
            $browser->loginAs($penyedia->user)
                ->visit("/penyedia/lowongan/{$lowonganLain->id}")
                ->assertSee('404')
                ->assertDontSee('Rahasia Mitra Lain')
                ->visit("/penyedia/lowongan/{$lowonganLain->id}/edit")
                ->assertSee('404')
                ->assertDontSee('Rahasia Mitra Lain');
        });
    }

    public function test_tamu_dan_mahasiswa_tidak_dapat_mengakses_manajemen_lowongan_penyedia(): void
    {
        $mahasiswa = MahasiswaProfileFactory::new()->create()->user;

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            $browser->logout()
                ->visit('/penyedia/lowongan')
                ->waitForRoute('login')
                ->assertRouteIs('login');

            $browser->loginAs($mahasiswa)
                ->visit('/penyedia/lowongan')
                ->assertSee('Akses ditolak');
        });
    }

    // ───────── F-10: Tambah Lowongan ─────────

    public function test_penyedia_dapat_menambah_lowongan_lengkap_beserta_hari_dan_jam_kerja(): void
    {
        $kategori = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Maju Digital']);

        $tanggalMulai = now()->toDateString();
        $tanggalDeadline = now()->addDays(14)->toDateString();

        $this->browse(function (Browser $browser) use ($penyedia, $kategori, $tanggalMulai, $tanggalDeadline) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->clickLink('+ Tambah Lowongan')
                ->waitForRoute('penyedia.lowongan.create')
                ->assertSee('Tambah Lowongan')
                ->type('#judul_posisi', 'Fullstack Developer Intern')
                ->type('#nama_perusahaan', 'PT Karya Bebas Indonesia')
                ->select('#kategori_id', (string) $kategori->id)
                ->select('#jenis_pekerjaan', 'magang')
                ->select('#tipe_lokasi', 'hybrid')
                ->type('#lokasi_kota', 'Bandung');

            $this->setInputNilai($browser, '#tanggal_mulai_pendaftaran', $tanggalMulai);
            $this->setInputNilai($browser, '#tanggal_deadline', $tanggalDeadline);
            $this->pilihHariKerja($browser, ['Senin', 'Rabu', 'Jumat']);
            $this->setInputNilai($browser, '#jam_mulai', '09:00');
            $this->setInputNilai($browser, '#jam_selesai', '16:00');

            $browser->type('#deskripsi', 'Mengembangkan fitur web aplikasi dengan Laravel dan Tailwind.')
                ->type('#persyaratan', 'Memahami dasar PHP, MySQL, dan Git.')
                ->type('#kompensasi', '3000000')
                ->press('Simpan Lowongan')
                ->waitForRoute('penyedia.lowongan.index')
                ->assertSee('Lowongan berhasil ditambahkan.')
                ->assertSee('Fullstack Developer Intern')
                ->assertSee('PT Karya Bebas Indonesia')
                ->assertSee('Software & Data')
                ->assertSee('Bandung')
                ->assertSee('Aktif');
        });

        $this->assertDatabaseHas('lowongan', [
            'penyedia_id' => $penyedia->id,
            'nama_perusahaan' => 'PT Karya Bebas Indonesia',
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Fullstack Developer Intern',
            'jenis_pekerjaan' => 'magang',
            'tipe_lokasi' => 'hybrid',
            'lokasi_kota' => 'Bandung',
            'waktu_kerja' => 'Senin, Rabu, Jumat, 09:00 - 16:00 WIB',
            'kompensasi' => '3000000',
            'status_aktif' => true,
        ]);
    }

    public function test_tambah_lowongan_menampilkan_error_validasi_jika_field_wajib_kosong(): void
    {
        $kategori = KategoriLowongan::factory()->bernama('Pemasaran')->create();
        $penyedia = PenyediaProfileFactory::new()->create();

        $this->browse(function (Browser $browser) use ($penyedia, $kategori) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan/tambah')
                ->select('#kategori_id', (string) $kategori->id)
                ->select('#jenis_pekerjaan', 'freelance')
                ->select('#tipe_lokasi', 'remote');

            $this->setInputNilai($browser, '#tanggal_mulai_pendaftaran', now()->toDateString());
            $this->setInputNilai($browser, '#tanggal_deadline', now()->addDays(7)->toDateString());

            // Bypass HTML5 required agar validasi server di controller diuji lewat form browser
            $browser->script("document.getElementById('form-tambah-lowongan').noValidate = true;");

            $browser->press('Simpan Lowongan')
                ->waitForText('Periksa kembali data yang Anda masukkan:')
                ->assertRouteIs('penyedia.lowongan.create');
        });

        $this->assertDatabaseCount('lowongan', 0);
    }

    // ───────── F-11 & F-12: Ubah Lowongan & Toggle Status ─────────

    public function test_penyedia_dapat_mengubah_informasi_lowongan_melalui_form_edit(): void
    {
        $kategoriLama = KategoriLowongan::factory()->bernama('Teknologi Informasi')->create();
        $kategoriBaru = KategoriLowongan::factory()->bernama('Data Analytics')->create();
        $penyedia = PenyediaProfileFactory::new()->create();

        $mulai = now()->toDateString();
        $deadline = now()->addDays(10)->toDateString();

        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategoriLama->id,
            'judul_posisi' => 'Junior Web Intern',
            'jenis_pekerjaan' => 'magang',
            'tipe_lokasi' => 'onsite',
            'lokasi_kota' => 'Surabaya',
            'waktu_kerja' => 'Senin - Jumat, 08:00 - 17:00 WIB',
            'tanggal_mulai_pendaftaran' => $mulai,
            'tanggal_deadline' => $deadline,
            'deskripsi' => 'Deskripsi lama.',
            'persyaratan' => 'Persyaratan lama.',
            'kompensasi' => 'Rp 1.500.000 / bulan',
        ]);

        $this->browse(function (Browser $browser) use ($penyedia, $lowongan, $kategoriBaru) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->clickLink('Edit')
                ->waitForRoute('penyedia.lowongan.edit', ['id' => $lowongan->id])
                ->assertSee('Edit Lowongan')
                ->assertInputValue('input[name="judul_posisi"]', 'Junior Web Intern')
                ->assertInputValue('input[name="lokasi_kota"]', 'Surabaya')
                ->type('input[name="judul_posisi"]', 'Data Analyst Part-time')
                ->select('select[name="kategori_id"]', (string) $kategoriBaru->id)
                ->select('select[name="jenis_pekerjaan"]', 'paruh_waktu')
                ->select('select[name="tipe_lokasi"]', 'remote')
                ->type('input[name="lokasi_kota"]', 'Jakarta')
                ->type('input[name="waktu_kerja"]', '20 Jam/Minggu (Fleksibel)')
                ->type('textarea[name="deskripsi"]', 'Menganalisis data transaksi dan membuat dashboard.')
                ->type('textarea[name="persyaratan"]', 'Menguasai SQL, Python, dan Looker Studio.')
                ->type('input[name="kompensasi"]', 'Rp 3.200.000 / bulan')
                ->press('Simpan Perubahan →')
                ->waitForRoute('penyedia.lowongan.show', ['id' => $lowongan->id])
                ->assertSee('Lowongan berhasil diperbarui.')
                ->assertSee('Data Analyst Part-time')
                ->assertSee('Data Analytics')
                ->assertSee('Paruh waktu')
                ->assertSee('Remote')
                ->assertSee('Jakarta')
                ->assertSee('20 Jam/Minggu (Fleksibel)')
                ->assertSee('Rp 3.200.000 / bulan')
                ->assertSee('Menganalisis data transaksi dan membuat dashboard.')
                ->assertSee('Menguasai SQL, Python, dan Looker Studio.');
        });

        $this->assertDatabaseHas('lowongan', [
            'id' => $lowongan->id,
            'kategori_id' => $kategoriBaru->id,
            'judul_posisi' => 'Data Analyst Part-time',
            'jenis_pekerjaan' => 'paruh_waktu',
            'tipe_lokasi' => 'remote',
            'lokasi_kota' => 'Jakarta',
            'waktu_kerja' => '20 Jam/Minggu (Fleksibel)',
            'kompensasi' => 'Rp 3.200.000 / bulan',
        ]);
    }

    public function test_penyedia_dapat_menutup_dan_mengaktifkan_kembali_lowongan(): void
    {
        $penyedia = PenyediaProfileFactory::new()->create();
        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'judul_posisi' => 'Mobile Developer Intern',
            'status_aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->assertSeeIn('tbody', 'Aktif')
                ->press('Tutup')
                ->waitForDialog()
                ->assertDialogOpened('Tutup lowongan ini?')
                ->acceptDialog()
                ->waitForText('Lowongan berhasil ditutup.')
                ->assertSeeIn('tbody', 'Ditutup')
                ->press('Aktifkan')
                ->waitForDialog()
                ->assertDialogOpened('Aktifkan kembali lowongan ini?')
                ->acceptDialog()
                ->waitForText('Lowongan berhasil diaktifkan kembali.')
                ->assertSeeIn('tbody', 'Aktif');
        });

        $this->assertTrue($lowongan->fresh()->status_aktif);
    }

    public function test_penyedia_dapat_membatalkan_konfirmasi_tutup_lowongan(): void
    {
        $penyedia = PenyediaProfileFactory::new()->create();
        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'judul_posisi' => 'DevOps Intern',
            'status_aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->press('Tutup')
                ->waitForDialog()
                ->dismissDialog()
                ->assertSeeIn('tbody', 'Aktif');
        });

        $this->assertTrue($lowongan->fresh()->status_aktif);
    }

    // ───────── F-12: Hapus Lowongan ─────────

    public function test_penyedia_dapat_membatalkan_konfirmasi_hapus_lowongan(): void
    {
        $penyedia = PenyediaProfileFactory::new()->create();
        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'judul_posisi' => 'Lowongan Tetap Ada',
        ]);

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->press('Hapus')
                ->waitForDialog()
                ->assertDialogOpened('Apakah Anda yakin ingin menghapus lowongan ini? Data yang dihapus tidak dapat dikembalikan.')
                ->dismissDialog()
                ->assertSee('Lowongan Tetap Ada');
        });

        $this->assertDatabaseHas('lowongan', ['id' => $lowongan->id]);
    }

    public function test_penyedia_dapat_menghapus_lowongan(): void
    {
        $penyedia = PenyediaProfileFactory::new()->create();
        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'judul_posisi' => 'Lowongan Akan Dihapus',
        ]);

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->assertSee('Lowongan Akan Dihapus')
                ->press('Hapus')
                ->waitForDialog()
                ->assertDialogOpened('Apakah Anda yakin ingin menghapus lowongan ini? Data yang dihapus tidak dapat dikembalikan.')
                ->acceptDialog()
                ->waitForText('Lowongan berhasil dihapus.')
                ->assertDontSee('Lowongan Akan Dihapus')
                ->assertSee('Belum Ada Lowongan');
        });

        $this->assertDatabaseMissing('lowongan', ['id' => $lowongan->id]);
    }
}
