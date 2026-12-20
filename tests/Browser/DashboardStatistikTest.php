<?php

namespace Tests\Browser;

use App\Models\KategoriLowongan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\LowonganTersimpan;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * SCRUM-20 (PBI-20 / F-20): Dashboard Statistik & Overview Mahasiswa.
 */
class DashboardStatistikTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function buatMahasiswa(MahasiswaProfileFactory $factory): MahasiswaProfile
    {
        $user = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Ilham Mahasiswa']);

        return $factory->create(['user_id' => $user->id, 'nama_lengkap' => 'Ilham Mahasiswa']);
    }

    /** Membuat lamaran dengan tanggal pengajuan $hariLalu hari yang lalu. */
    private function buatLamaran(MahasiswaProfile $mhs, Lowongan $lowongan, string $status, int $hariLalu): Lamaran
    {
        $lamaran = Lamaran::create([
            'lowongan_id'    => $lowongan->id,
            'mahasiswa_id'   => $mhs->id,
            'surat_lamaran'  => 'Saya tertarik dengan posisi ini.',
            'status_lamaran' => $status,
        ]);
        $lamaran->forceFill(['created_at' => now()->subDays($hariLalu)])->save();

        return $lamaran;
    }

    public function test_tamu_dialihkan_ke_login_saat_membuka_dashboard(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/dashboard')
                ->assertRouteIs('login');
        });
    }

    public function test_mahasiswa_dengan_profil_kosong_melihat_statistik_awal(): void
    {
        $mhs = $this->buatMahasiswa(MahasiswaProfileFactory::new()->kosong());

        $this->browse(function (Browser $browser) use ($mhs) {
            $browser->loginAs($mhs->user)
                ->visit('/dashboard')
                ->assertSee('Selamat Datang di KerjaKita, Ilham Mahasiswa!')
                ->assertPresent('@panel-statistik')
                ->assertSeeIn('@panel-statistik', 'Ringkasan Statistik & Overview Mahasiswa')
                // Hanya "Nama Lengkap" yang terisi: 1 dari 11 item = 9%
                ->assertSeeIn('@stat-kelengkapan', '9%')
                ->assertSeeIn('@stat-kelengkapan', '(1/11 item)')
                ->assertSeeIn('@stat-kelengkapan', 'Perlu Dilengkapi')
                ->assertSeeIn('@stat-total-lamaran', '0')
                ->assertSeeIn('@stat-diterima', '0')
                ->assertSeeIn('@stat-belum-diterima', '0')
                ->assertSeeIn('@checklist-profil', 'Belum diisi')
                ->assertSeeIn('@lamaran-terbaru', 'Anda belum mengajukan lamaran pekerjaan.')
                ->assertSeeIn('@link-lowongan-tersimpan', '0 Lowongan');
        });
    }

    public function test_mahasiswa_dengan_profil_lengkap_dan_lamaran_melihat_statistik_yang_benar(): void
    {
        $mhs = $this->buatMahasiswa(MahasiswaProfileFactory::new()->lengkap());

        $kategori = KategoriLowongan::factory()->bernama('Software')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Maju']);
        $buatLowongan = fn (string $judul) => Lowongan::factory()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => $judul,
        ]);

        // 4 lamaran: 1 diterima, 3 belum diterima. Yang paling lama tidak masuk 3 terbaru.
        $this->buatLamaran($mhs, $buatLowongan('Posisi Paling Lama'), Lamaran::STATUS_TERKIRIM, 10);
        $this->buatLamaran($mhs, $buatLowongan('Backend Intern'), 'Diterima', 3);
        $this->buatLamaran($mhs, $buatLowongan('UI/UX Designer'), Lamaran::STATUS_TERKIRIM, 2);
        $this->buatLamaran($mhs, $buatLowongan('Data Analyst'), 'Ditinjau', 1);

        // 2 lowongan tersimpan
        foreach (['Frontend Intern', 'QA Tester'] as $judul) {
            LowonganTersimpan::create([
                'mahasiswa_id' => $mhs->id,
                'lowongan_id'  => $buatLowongan($judul)->id,
            ]);
        }

        $this->browse(function (Browser $browser) use ($mhs) {
            $browser->loginAs($mhs->user)
                ->visit('/dashboard')
                ->assertSeeIn('@stat-kelengkapan', '100%')
                ->assertSeeIn('@stat-kelengkapan', '(11/11 item)')
                ->assertSeeIn('@stat-kelengkapan', 'Profil Lengkap')
                ->assertSeeIn('@stat-total-lamaran', '4')
                ->assertSeeIn('@stat-diterima', '1')
                ->assertSeeIn('@stat-belum-diterima', '3')
                ->assertDontSeeIn('@checklist-profil', 'Belum diisi')
                // Lamaran terbaru: 3 terakhir, yang paling lama tidak tampil
                ->assertSeeIn('@lamaran-terbaru', 'Data Analyst')
                ->assertSeeIn('@lamaran-terbaru', 'UI/UX Designer')
                ->assertSeeIn('@lamaran-terbaru', 'Backend Intern')
                ->assertSeeIn('@lamaran-terbaru', 'Diterima')
                ->assertDontSeeIn('@lamaran-terbaru', 'Posisi Paling Lama')
                ->assertSeeIn('@link-lowongan-tersimpan', '2 Lowongan');
        });
    }

    public function test_link_lowongan_tersimpan_mengarah_ke_halaman_lowongan_tersimpan(): void
    {
        $mhs = $this->buatMahasiswa(MahasiswaProfileFactory::new());

        $this->browse(function (Browser $browser) use ($mhs) {
            $browser->loginAs($mhs->user)
                ->visit('/dashboard')
                ->click('@link-lowongan-tersimpan')
                ->waitForRoute('mahasiswa.lowongan_tersimpan')
                ->assertRouteIs('mahasiswa.lowongan_tersimpan');
        });
    }

    public function test_penyedia_tidak_melihat_panel_statistik_mahasiswa(): void
    {
        $penyedia = PenyediaProfileFactory::new()->create();

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia->user)
                ->visit('/dashboard')
                ->assertSee('Kelola Lowongan')
                ->assertMissing('@panel-statistik')
                ->assertMissing('@panel-lowongan-terbaru')
                ->assertDontSee('Ringkasan Statistik & Overview Mahasiswa');
        });
    }

    public function test_dashboard_mahasiswa_menampilkan_lowongan_terbaru_dan_auto_update_tanpa_reload(): void
    {
        $mhs = $this->buatMahasiswa(MahasiswaProfileFactory::new()->lengkap());
        $kategori = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Mitra Otomatis']);

        Lowongan::factory()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Lowongan Awal Aktif',
            'lokasi_kota'  => 'Bandung',
            'status_aktif' => true,
        ]);

        Lowongan::factory()->ditutup()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Lowongan Awal Ditutup',
        ]);

        $this->browse(function (Browser $browser) use ($mhs, $penyedia, $kategori) {
            $browser->loginAs($mhs->user)
                ->visit('/dashboard')
                ->assertPresent('@panel-lowongan-terbaru')
                ->assertSeeIn('@list-lowongan-terbaru', 'Lowongan Awal Aktif')
                ->assertSeeIn('@list-lowongan-terbaru', 'PT Mitra Otomatis')
                ->assertSeeIn('@list-lowongan-terbaru', 'Bandung')
                ->assertDontSeeIn('@list-lowongan-terbaru', 'Lowongan Awal Ditutup');

            // Simulasikan penyedia mem-posting lowongan baru saat dashboard pelamar tetap terbuka
            $lowonganBaru = Lowongan::factory()->create([
                'penyedia_id'  => $penyedia->id,
                'kategori_id'  => $kategori->id,
                'judul_posisi' => 'AI Engineer Intern Terbaru',
                'lokasi_kota'  => 'Yogyakarta',
                'status_aktif' => true,
            ]);

            // Tunggu polling otomatis (tanpa reload halaman manual) menampilkan lowongan baru
            $browser->waitForTextIn('@list-lowongan-terbaru', 'AI Engineer Intern Terbaru', 10)
                ->assertSeeIn('@list-lowongan-terbaru', 'Yogyakarta')
                ->click("div[data-lowongan-id=\"{$lowonganBaru->id}\"] a")
                ->waitForRoute('mahasiswa.lowongan')
                ->waitForTextIn('#detailJobTitle', 'AI Engineer Intern Terbaru', 10);
        });
    }

    public function test_penyedia_melihat_ringkasan_jumlah_pelamar_dan_auto_update_tanpa_reload(): void
    {
        $kategori = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Pantau Pelamar']);

        $lowongan = Lowongan::factory()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Mobile Developer Intern',
            'status_aktif' => true,
        ]);

        $pelamar = MahasiswaProfileFactory::new()->lengkap()->create([
            'nama_lengkap' => 'Siti Pelamar Baru',
        ]);

        $this->browse(function (Browser $browser) use ($penyedia, $lowongan, $pelamar) {
            $browser->loginAs($penyedia->user)
                ->visit('/dashboard')
                ->assertPresent('@panel-statistik-penyedia')
                ->assertSeeIn('@stat-penyedia-total-pelamar', '0')
                ->assertSeeIn('@tabel-pelamar-per-lowongan', 'Mobile Developer Intern')
                ->assertSeeIn('@tabel-pelamar-per-lowongan', '0 Pelamar');

            // Simulasikan mahasiswa mengajukan lamaran saat dashboard penyedia terbuka
            Lamaran::create([
                'lowongan_id'    => $lowongan->id,
                'mahasiswa_id'   => $pelamar->id,
                'surat_lamaran'  => 'Saya sangat tertarik bergabung.',
                'status_lamaran' => Lamaran::STATUS_TERKIRIM,
            ]);

            $browser->waitForTextIn('@stat-penyedia-total-pelamar', '1', 10)
                ->waitForTextIn('@tabel-pelamar-per-lowongan', '1 Pelamar', 10)
                ->click("div[data-penyedia-lowongan-id=\"{$lowongan->id}\"] a")
                ->waitForRoute('penyedia.lowongan.pelamar', ['id' => $lowongan->id])
                ->waitForText('Siti Pelamar Baru', 10);
        });
    }
}
