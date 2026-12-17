<?php

namespace Tests\Browser;

use App\Models\KategoriLowongan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\MahasiswaProfile;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * SCRUM-26 (PBI-26 & F-17): Halaman Daftar Pelamar, Filter Status, Modal Profil & Unduh CV Penyedia.
 */
class DaftarPelamarPenyediaTest extends DuskTestCase
{
    use DatabaseMigrations;

    private const NAMA_MITRA_UTAMA = 'PT Aman Sentosa';
    private const NAMA_PELAMAR_UTAMA = 'Daniel Desmon';
    private const SELECT_FILTER_STATUS = '#filter-status';

    private function buatLowonganMitra(string $judulPosisi, string $namaOrganisasi = self::NAMA_MITRA_UTAMA): Lowongan
    {
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => $namaOrganisasi]);
        $kategori = KategoriLowongan::factory()->bernama('Jaringan & Infrastruktur')->create();

        return Lowongan::factory()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => $judulPosisi,
        ]);
    }

    /**
     * @param  array<string, mixed>  $atributProfil
     */
    private function buatPelamar(array $atributProfil): MahasiswaProfile
    {
        return MahasiswaProfileFactory::new()->lengkap()->create($atributProfil);
    }

    private function urlDaftarPelamar(Lowongan $lowongan): string
    {
        return "/penyedia/lowongan/{$lowongan->id}/pelamar";
    }

    /**
     * PBI-26: Penyedia melihat daftar pelamar aktif pada lowongan miliknya
     * dan tidak melihat lamaran yang sudah dibatalkan oleh mahasiswa.
     */
    public function test_penyedia_melihat_daftar_pelamar_tanpa_lamaran_dibatalkan(): void
    {
        $lowongan = $this->buatLowonganMitra('Network Engineer');
        $pelamarAktif = $this->buatPelamar([
            'nama_lengkap'  => self::NAMA_PELAMAR_UTAMA,
            'nim'           => '102022400213',
            'universitas'   => 'Telkom University',
            'program_studi' => 'Sistem Informasi',
        ]);
        $pelamarBatal = $this->buatPelamar(['nama_lengkap' => 'Raka Dibatalkan']);

        $cvPath = 'lamaran_cv/cv_daniel.pdf';
        Storage::disk('public')->put($cvPath, '%PDF-1.4 dummy pdf');

        Lamaran::create([
            'lowongan_id'      => $lowongan->id,
            'mahasiswa_id'     => $pelamarAktif->id,
            'cv_snapshot_path' => $cvPath,
            'status_lamaran'   => Lamaran::STATUS_TERKIRIM,
        ]);
        Lamaran::create([
            'lowongan_id'    => $lowongan->id,
            'mahasiswa_id'   => $pelamarBatal->id,
            'status_lamaran' => Lamaran::STATUS_DIBATALKAN,
        ]);

        $this->browse(function (Browser $browser) use ($lowongan) {
            $browser->loginAs($lowongan->penyedia->user)
                ->visit($this->urlDaftarPelamar($lowongan))
                ->waitForText(self::NAMA_PELAMAR_UTAMA, 15)
                ->assertSee('Network Engineer')
                ->assertSee('1 pelamar')
                ->assertSee('102022400213')
                ->assertSee('Telkom University')
                ->assertSee(Lamaran::STATUS_TERKIRIM)
                ->assertDontSee('Raka Dibatalkan');
        });
    }

    /**
     * PBI-26: Penyedia dapat membuka modal profil lengkap pelamar, membaca surat lamaran,
     * serta mengunduh snapshot CV PDF pelamar.
     */
    public function test_penyedia_dapat_membuka_modal_profil_dan_mengunduh_cv_pelamar(): void
    {
        $lowongan = $this->buatLowonganMitra('Cloud Infrastructure Intern');
        $portfolioUrl = 'https://github.com/danieldesmon';
        $keahlian = 'Cisco, MikroTik, Linux, Docker';
        $surat = 'Saya memiliki sertifikasi jaringan dan siap mengikuti magang.';

        $pelamar = $this->buatPelamar([
            'nama_lengkap'  => self::NAMA_PELAMAR_UTAMA,
            'keahlian'      => $keahlian,
            'portfolio_url' => $portfolioUrl,
        ]);

        $cvPath = 'lamaran_cv/cv_cloud.pdf';
        Storage::disk('public')->put($cvPath, '%PDF-1.4 dummy cv pdf');

        Lamaran::create([
            'lowongan_id'      => $lowongan->id,
            'mahasiswa_id'     => $pelamar->id,
            'surat_lamaran'    => $surat,
            'cv_snapshot_path' => $cvPath,
            'status_lamaran'   => Lamaran::STATUS_TERKIRIM,
        ]);

        $this->browse(function (Browser $browser) use ($lowongan, $keahlian, $surat, $portfolioUrl) {
            $browser->loginAs($lowongan->penyedia->user)
                ->visit($this->urlDaftarPelamar($lowongan))
                ->waitForText(self::NAMA_PELAMAR_UTAMA, 15)
                ->click('button[data-aksi="profil"]')
                ->waitFor('#m-nama', 5)
                ->assertSeeIn('#m-nama', self::NAMA_PELAMAR_UTAMA)
                ->assertSeeIn('#m-keahlian', $keahlian)
                ->assertSeeIn('#m-surat', $surat)
                ->assertSeeIn('#m-portfolio', $portfolioUrl)
                ->click('#m-unduh')
                ->waitForText('CV berhasil diunduh.', 10)
                ->click('#m-tutup2');

            $modalTertutup = $browser->script("return document.getElementById('modal').classList.contains('hidden');");
            $this->assertTrue((bool) $modalTertutup[0]);
        });
    }

    /**
     * PBI-26: Penyedia dapat menyaring daftar pelamar berdasarkan dropdown status lamaran.
     */
    public function test_penyedia_dapat_memfilter_pelamar_berdasarkan_status(): void
    {
        $lowongan = $this->buatLowonganMitra('Cyber Security Intern');
        $mhsTerkirim = $this->buatPelamar(['nama_lengkap' => 'Budi Terkirim']);
        $mhsDiterima = $this->buatPelamar(['nama_lengkap' => 'Siti Diterima']);

        Lamaran::create([
            'lowongan_id'    => $lowongan->id,
            'mahasiswa_id'   => $mhsTerkirim->id,
            'status_lamaran' => Lamaran::STATUS_TERKIRIM,
        ]);
        Lamaran::create([
            'lowongan_id'    => $lowongan->id,
            'mahasiswa_id'   => $mhsDiterima->id,
            'status_lamaran' => 'Diterima',
        ]);

        $this->browse(function (Browser $browser) use ($lowongan) {
            $browser->loginAs($lowongan->penyedia->user)
                ->visit($this->urlDaftarPelamar($lowongan))
                ->waitForText('Budi Terkirim', 15)
                ->assertSee('Siti Diterima')
                ->select(self::SELECT_FILTER_STATUS, 'Diterima')
                ->waitUntilMissing('#loading', 10)
                ->waitForText('Siti Diterima', 10)
                ->assertDontSee('Budi Terkirim')
                ->assertSee('1 pelamar')
                ->select(self::SELECT_FILTER_STATUS, 'Ditolak')
                ->waitForText('Belum Ada Pelamar', 10);
        });
    }

    /**
     * PBI-26 (RBAC): Penyedia lain ditolak (404) saat mencoba membuka halaman pelamar
     * untuk lowongan yang bukan miliknya.
     */
    public function test_penyedia_lain_tidak_dapat_mengakses_halaman_pelamar_mitra_lain(): void
    {
        $lowongan = $this->buatLowonganMitra('DevOps Intern', 'PT Pemilik Asli');
        $penyediaLain = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Mitra Lain']);

        $this->browse(function (Browser $browser) use ($penyediaLain, $lowongan) {
            $browser->loginAs($penyediaLain->user)
                ->visit($this->urlDaftarPelamar($lowongan))
                ->assertSee('404');
        });
    }
}
