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
 * Modul M6 (F-16, F-17, F-18 & PBI-22): Pengajuan, Riwayat, Ubah & Pembatalan Lamaran Mahasiswa.
 */
class LamaranMahasiswaTest extends DuskTestCase
{
    use DatabaseMigrations;

    private const URL_LOWONGAN_MAHASISWA = '/mahasiswa/lowongan';
    private const URL_LAMARAN_MAHASISWA = '/mahasiswa/lamaran';
    private const BTN_APPLY_NOW = '#btnApplyNow';
    private const BTN_SUBMIT_APPLY = '#btnSubmitApplyModal';
    private const INPUT_SURAT_APPLY = '#applySuratLamaran';
    private const INPUT_SURAT_EDIT = '#editSuratLamaran';

    private function siapkanLowongan(string $judulPosisi, string $namaOrganisasi): Lowongan
    {
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => $namaOrganisasi]);
        $kategori = KategoriLowongan::factory()->create();

        return Lowongan::factory()->magang()->remote()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => $judulPosisi,
        ]);
    }

    private function siapkanMahasiswaLengkap(string $namaLengkap = 'Daniel Desmon'): MahasiswaProfile
    {
        $cvPath = 'cv/cv_mhs_' . uniqid() . '.pdf';
        Storage::disk('public')->put($cvPath, '%PDF-1.4 dummy cv content');

        return MahasiswaProfileFactory::new()->lengkap()->denganCv($cvPath)->create([
            'nama_lengkap' => $namaLengkap,
        ]);
    }

    /**
     * F-16: Mahasiswa dengan profil lengkap dan CV aktif dapat mengajukan lamaran
     * melalui modal halaman eksplorasi lowongan hingga tercatat di riwayat lamaran.
     */
    public function test_mahasiswa_dapat_mengajukan_lamaran_dari_halaman_lowongan(): void
    {
        $lowongan = $this->siapkanLowongan('Backend Laravel Intern', 'PT Nusantara Digital');
        $mhs = $this->siapkanMahasiswaLengkap();
        $motivasi = 'Saya siap berkontribusi penuh pada posisi Backend Laravel Intern.';

        $this->browse(function (Browser $browser) use ($mhs, $lowongan, $motivasi) {
            $browser->loginAs($mhs->user)
                ->visit(self::URL_LOWONGAN_MAHASISWA)
                ->waitForText($lowongan->judul_posisi, 15)
                ->waitFor(self::BTN_APPLY_NOW, 10)
                ->click(self::BTN_APPLY_NOW)
                ->waitFor(self::INPUT_SURAT_APPLY, 5)
                ->assertSeeIn('#applyModalJobTitle', $lowongan->judul_posisi)
                ->type(self::INPUT_SURAT_APPLY, $motivasi)
                ->click(self::BTN_SUBMIT_APPLY)
                ->waitForText('Lamaran Terkirim', 10)
                ->visit(self::URL_LAMARAN_MAHASISWA)
                ->waitForText($lowongan->judul_posisi, 10)
                ->assertSee(Lamaran::STATUS_TERKIRIM)
                ->assertSee($motivasi);
        });
    }

    /**
     * F-16 & PBI-22: Mahasiswa yang profil wajib atau CV-nya belum lengkap
     * melihat peringatan pada modal lamaran dan tombol kirim dinonaktifkan.
     */
    public function test_mahasiswa_dengan_profil_belum_lengkap_dicegah_melamar(): void
    {
        $lowongan = $this->siapkanLowongan('QA Automation Intern', 'PT Siber Kreasi');
        $mhsBelumLengkap = MahasiswaProfileFactory::new()->kosong()->create([
            'nama_lengkap' => 'Mahasiswa Baru',
        ]);

        $this->browse(function (Browser $browser) use ($mhsBelumLengkap, $lowongan) {
            $browser->loginAs($mhsBelumLengkap->user)
                ->visit(self::URL_LOWONGAN_MAHASISWA)
                ->waitForText($lowongan->judul_posisi, 15)
                ->waitForText('Profil Wajib Anda Belum Lengkap', 10)
                ->waitFor(self::BTN_APPLY_NOW, 10)
                ->click(self::BTN_APPLY_NOW)
                ->waitForText('Profil Wajib Belum Lengkap', 5)
                ->assertSeeIn('#btnSubmitApplyText', 'Lengkapi Profil Dahulu')
                ->assertDisabled(self::BTN_SUBMIT_APPLY);
        });
    }

    /**
     * F-17 & F-18: Mahasiswa dapat memperbarui isi surat lamaran pada halaman riwayat
     * selama lamaran masih berstatus Terkirim.
     */
    public function test_mahasiswa_dapat_mengubah_surat_lamaran_di_riwayat(): void
    {
        $lowongan = $this->siapkanLowongan('UI/UX Designer Intern', 'PT Desain Kreatif');
        $mhs = $this->siapkanMahasiswaLengkap('Mahasiswa Desain');
        $suratAwal = 'Surat lamaran versi awal sebelum revisi.';
        $suratBaru = 'Surat lamaran terbaru setelah memperbarui portofolio desain.';

        Storage::disk('public')->put('lamaran_cv/snap_awal.pdf', '%PDF-1.4 dummy snapshot');
        Lamaran::create([
            'lowongan_id'      => $lowongan->id,
            'mahasiswa_id'     => $mhs->id,
            'surat_lamaran'    => $suratAwal,
            'cv_snapshot_path' => 'lamaran_cv/snap_awal.pdf',
            'status_lamaran'   => Lamaran::STATUS_TERKIRIM,
        ]);

        $this->browse(function (Browser $browser) use ($mhs, $lowongan, $suratAwal, $suratBaru) {
            $browser->loginAs($mhs->user)
                ->visit(self::URL_LAMARAN_MAHASISWA)
                ->waitForText($lowongan->judul_posisi, 15)
                ->assertSee($suratAwal)
                ->press('Edit Surat')
                ->waitFor(self::INPUT_SURAT_EDIT, 5)
                ->clear(self::INPUT_SURAT_EDIT)
                ->type(self::INPUT_SURAT_EDIT, $suratBaru)
                ->click('#btnSubmitEdit')
                ->waitForText($suratBaru, 10)
                ->assertDontSee($suratAwal);
        });
    }

    /**
     * F-17 & F-18: Mahasiswa dapat membatalkan lamaran aktif dan menyaring
     * daftar riwayat menggunakan tab filter status Dibatalkan.
     */
    public function test_mahasiswa_dapat_membatalkan_lamaran_dan_memfilter_status(): void
    {
        $lowongan = $this->siapkanLowongan('Data Analyst Intern', 'PT Analitika Data');
        $mhs = $this->siapkanMahasiswaLengkap('Mahasiswa Analitik');

        Lamaran::create([
            'lowongan_id'    => $lowongan->id,
            'mahasiswa_id'   => $mhs->id,
            'surat_lamaran'  => 'Lamaran untuk posisi analisis data.',
            'status_lamaran' => Lamaran::STATUS_TERKIRIM,
        ]);

        $this->browse(function (Browser $browser) use ($mhs, $lowongan) {
            $browser->loginAs($mhs->user)
                ->visit(self::URL_LAMARAN_MAHASISWA)
                ->waitForText($lowongan->judul_posisi, 15)
                ->assertSeeIn('#stat-total', '1')
                ->press('Batalkan')
                ->waitForDialog(5)
                ->acceptDialog()
                ->waitForText('Lamaran Dibatalkan', 10)
                ->click('button[data-status="Dibatalkan"]')
                ->waitForText($lowongan->judul_posisi, 10)
                ->assertSee(Lamaran::STATUS_DIBATALKAN);
        });
    }
}
