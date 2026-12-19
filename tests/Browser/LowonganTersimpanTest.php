<?php

namespace Tests\Browser;

use App\Models\KategoriLowongan;
use App\Models\Lowongan;
use App\Models\LowonganTersimpan;
use App\Models\MahasiswaProfile;
use App\Models\User;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Automated E2E Testing (Laravel Dusk) - Modul M5: Lowongan Tersimpan & Pengajuan Lamaran Cepat (PBI-15 & PBI-25).
 *
 * Test Strategy (Black-Box E2E, Equivalence Partitioning & Boundary Conditions):
 * 1. Empty State Boundary (0 data simpanan):
 *    - Mahasiswa yang belum menyimpan lowongan melihat empty state awal dan counter 0.
 * 2. Multi-Filter, Summary Counter & Filter Empty State Partitioning:
 *    - Summary header menampilkan jumlah total, aktif, dan ditutup secara akurat.
 *    - Filter kategori, filter status aktif/ditutup, pencarian kata kunci, empty state khusus filter, dan Reset Filter.
 * 3. Real-Time Inline Note Editing & Character Counter Boundary:
 *    - Penyuntingan catatan langsung di dalam kartu memperbarui penghitung karakter (0/2000),
 *      melakukan auto-save ke API, menampilkan status "✓ Tersimpan", dan tersimpan di database.
 * 4. Delete Saved Job Confirmation Dialog:
 *    - Menghapus simpanan melalui dialog konfirmasi JavaScript dan memverifikasi data terhapus dari layar & DB.
 * 5. Quick Apply Partitioning (Closed Job vs Missing CV vs Valid CV):
 *    - Lowongan ditutup -> tombol lamar nonaktif ("Lowongan Ditutup").
 *    - Lowongan aktif tanpa CV fisik -> modal menampilkan pesan error & tautan ke halaman profil.
 *    - Lowongan aktif dengan CV valid -> lamaran terkirim, tombol kartu berubah menjadi "✓ Sudah Dilamar", dan tercatat di DB.
 */
class LowonganTersimpanTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function buatMahasiswa(bool $denganCv = false, ?string $cvPath = null): MahasiswaProfile
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Hadi Saputra',
        ]);

        $factory = MahasiswaProfileFactory::new()->lengkap();

        return $factory->create([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Hadi Saputra',
            'cv_file_path' => $denganCv ? $cvPath : null,
        ]);
    }

    public function test_mahasiswa_melihat_empty_state_awal_saat_belum_ada_simpanan(): void
    {
        $mhs = $this->buatMahasiswa();

        $this->browse(function (Browser $browser) use ($mhs) {
            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan-tersimpan')
                ->waitForText('Belum Ada Lowongan Tersimpan', 10)
                ->assertSeeIn('#metricCounterNumber', '0')
                ->assertSeeIn('#metricActiveCount', '0')
                ->assertSeeIn('#metricClosedCount', '0')
                ->assertSee('Cari Lowongan Sekarang');
        });
    }

    public function test_mahasiswa_dapat_memfilter_arsip_kategori_status_pencarian_dan_reset(): void
    {
        $mhs = $this->buatMahasiswa();
        $katSoft = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $katDesign = KategoriLowongan::factory()->bernama('UI/UX Design')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Teknologi Nusantara']);

        $jobAktifSoft = Lowongan::factory()->magang()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $katSoft->id,
            'judul_posisi' => 'Frontend Developer Intern',
            'status_aktif' => true,
        ]);

        $jobAktifDesign = Lowongan::factory()->freelance()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $katDesign->id,
            'judul_posisi' => 'UI/UX Designer Freelance',
            'status_aktif' => true,
        ]);

        $jobDitutup = Lowongan::factory()->ditutup()->magang()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $katSoft->id,
            'judul_posisi' => 'Mobile App Batch Ditutup',
        ]);

        LowonganTersimpan::create([
            'mahasiswa_id'    => $mhs->id,
            'lowongan_id'     => $jobAktifSoft->id,
            'catatan_pribadi' => 'Target utama semester 5',
        ]);
        LowonganTersimpan::create([
            'mahasiswa_id'    => $mhs->id,
            'lowongan_id'     => $jobAktifDesign->id,
            'catatan_pribadi' => 'Siapkan portofolio Figma',
        ]);
        LowonganTersimpan::create([
            'mahasiswa_id'    => $mhs->id,
            'lowongan_id'     => $jobDitutup->id,
            'catatan_pribadi' => 'Arsip referensi batch lalu',
        ]);

        $this->browse(function (Browser $browser) use ($mhs, $katDesign) {
            $designSlug = $katDesign->slug;

            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan-tersimpan')
                ->waitForText('Frontend Developer Intern', 10)
                ->assertSeeIn('#metricCounterNumber', '3')
                ->assertSeeIn('#metricActiveCount', '2')
                ->assertSeeIn('#metricClosedCount', '1')
                // 1. Filter status "Ditutup"
                ->select('#savedStatusFilter', 'ditutup')
                ->waitUntilMissingText('Frontend Developer Intern', 10)
                ->assertSee('Mobile App Batch Ditutup')
                ->assertSee('Lowongan Ditutup')
                // 2. Reset Filter -> semua kembali tampil
                ->click('#btnResetSavedFilters')
                ->waitForText('Frontend Developer Intern', 10)
                ->assertSee('UI/UX Designer Freelance')
                // 3. Filter kategori "UI/UX Design" (tunggu dropdown kategori terisi dari API)
                ->waitFor("#savedCategoryFilter option[value=\"{$designSlug}\"]", 10)
                ->select('#savedCategoryFilter', $designSlug)
                ->waitUntilMissingText('Frontend Developer Intern', 10)
                ->assertSee('UI/UX Designer Freelance')
                // 4. Pencarian kata kunci tidak cocok -> Empty state khusus filter
                ->type('#savedSearchInput', 'KataKunciTidakCocok999')
                ->waitForText('Tidak Ada Arsip yang Sesuai Filter', 10)
                ->assertSee('Reset Semua Filter')
                // 5. Klik tombol Reset Semua Filter dari empty state
                ->press('Reset Semua Filter')
                ->waitForText('Frontend Developer Intern', 10);
        });
    }

    public function test_mahasiswa_dapat_menyunting_catatan_pribadi_secara_realtime(): void
    {
        $mhs = $this->buatMahasiswa();
        $kategori = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Digital Prima']);

        $job = Lowongan::factory()->magang()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Backend Engineer Intern',
            'status_aktif' => true,
        ]);

        LowonganTersimpan::create([
            'mahasiswa_id'    => $mhs->id,
            'lowongan_id'     => $job->id,
            'catatan_pribadi' => 'Catatan awal',
        ]);

        $catatanBaru = 'Update jadwal wawancara hari Kamis pukul 10.00 WIB.';

        $this->browse(function (Browser $browser) use ($mhs, $job, $catatanBaru) {
            $selectorInput = '#inline-note-' . $job->id;
            $selectorStatus = '#inline-note-status-' . $job->id;
            $selectorCounter = '#inline-note-count-' . $job->id;
            $selectorSaveBtn = '#btn-save-inline-note-' . $job->id;

            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan-tersimpan')
                ->waitFor($selectorInput, 10)
                ->clear($selectorInput)
                ->type($selectorInput, $catatanBaru)
                ->assertSeeIn($selectorCounter, strlen($catatanBaru) . '/2000')
                ->click($selectorSaveBtn)
                ->waitForTextIn($selectorStatus, 'Tersimpan', 10);
        });

        $this->assertDatabaseHas('lowongan_tersimpan', [
            'mahasiswa_id'    => $mhs->id,
            'lowongan_id'     => $job->id,
            'catatan_pribadi' => $catatanBaru,
        ]);
    }

    public function test_mahasiswa_dapat_menghapus_lowongan_dari_daftar_simpanan(): void
    {
        $mhs = $this->buatMahasiswa();
        $kategori = KategoriLowongan::factory()->bernama('Data Analytics')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Data Mandiri']);

        $job = Lowongan::factory()->freelance()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Data Analyst Freelance',
            'status_aktif' => true,
        ]);

        $saved = LowonganTersimpan::create([
            'mahasiswa_id' => $mhs->id,
            'lowongan_id'  => $job->id,
        ]);

        $this->browse(function (Browser $browser) use ($mhs, $saved) {
            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan-tersimpan')
                ->waitForText('Data Analyst Freelance', 10)
                ->click("#saved-item-{$saved->id} button[title='Hapus dari Simpanan']")
                ->waitForDialog(5)
                ->acceptDialog()
                ->waitForText('Belum Ada Lowongan Tersimpan', 10)
                ->assertSeeIn('#metricCounterNumber', '0');
        });

        $this->assertDatabaseMissing('lowongan_tersimpan', [
            'id' => $saved->id,
        ]);
    }

    public function test_pengajuan_lamaran_cepat_validasi_cv_berhasil_lamar_dan_proteksi_lowongan_ditutup(): void
    {
        $cvPath = 'cv/dusk_test_cv_' . uniqid() . '.pdf';
        $mhsTanpaCv = $this->buatMahasiswa(false);
        $mhsDenganCv = $this->buatMahasiswa(true, $cvPath);

        $kategori = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT KerjaKita Mitra']);

        $jobAktif = Lowongan::factory()->magang()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Software Engineer Intern',
            'status_aktif' => true,
        ]);

        $jobDitutup = Lowongan::factory()->ditutup()->magang()->create([
            'penyedia_id'  => $penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'DevOps Intern Ditutup',
        ]);

        LowonganTersimpan::create(['mahasiswa_id' => $mhsTanpaCv->id, 'lowongan_id' => $jobAktif->id]);
        $savedClosed = LowonganTersimpan::create(['mahasiswa_id' => $mhsTanpaCv->id, 'lowongan_id' => $jobDitutup->id]);
        LowonganTersimpan::create(['mahasiswa_id' => $mhsDenganCv->id, 'lowongan_id' => $jobAktif->id]);

        // Buat file fisik CV sementara pada disk public agar terbaca oleh server HTTP Dusk
        Storage::disk('public')->put($cvPath, '%PDF-1.4 Dummy CV untuk pengujian Laravel Dusk');

        try {
            $this->browse(function (Browser $browser) use ($mhsTanpaCv, $mhsDenganCv, $savedClosed) {
                // 1. Negative + Boundary: Lowongan ditutup tombol disabled, dan lamaran tanpa CV ditolak dengan link profil
                $browser->loginAs($mhsTanpaCv->user)
                    ->visit('/mahasiswa/lowongan-tersimpan')
                    ->waitForText('Software Engineer Intern', 10)
                    ->assertPresent("#saved-item-{$savedClosed->id} button[disabled]")
                    ->press('Ajukan Lamaran')
                    ->waitFor('#applySavedJobModal:not(.hidden)', 5)
                    ->type('#applySavedSuratLamaran', 'Saya berminat melamar posisi ini.')
                    ->click('#btnSubmitApplySaved')
                    ->waitFor('#applySavedErrorBox:not(.hidden)', 10)
                    ->assertSeeIn('#applySavedErrorText', 'Unggah CV terlebih dahulu')
                    ->assertPresent('#applySavedProfileLink:not(.hidden)')
                    ->click('#applySavedJobModal button[onclick="closeApplySavedModal()"]');

                // 2. Positive: Mahasiswa dengan CV valid berhasil mengirim lamaran cepat
                $browser->loginAs($mhsDenganCv->user)
                    ->visit('/mahasiswa/lowongan-tersimpan')
                    ->waitForText('Software Engineer Intern', 10)
                    ->press('Ajukan Lamaran')
                    ->waitFor('#applySavedJobModal:not(.hidden)', 5)
                    ->type('#applySavedSuratLamaran', 'Halo tim rekruter, saya siap berkontribusi penuh pada posisi ini.')
                    ->click('#btnSubmitApplySaved')
                    ->waitForText('Sudah Dilamar', 10)
                    ->assertSee('Sudah Dilamar (Terkirim)');
            });

            $this->assertDatabaseHas('lamaran', [
                'mahasiswa_id'   => $mhsDenganCv->id,
                'lowongan_id'    => $jobAktif->id,
                'status_lamaran' => 'Terkirim',
            ]);
        } finally {
            // Bersihkan file CV sementara dan snapshot CV hasil test
            Storage::disk('public')->delete($cvPath);
            foreach (Storage::disk('public')->files('lamaran_cv') as $snapshot) {
                if (str_contains($snapshot, "lamaran_{$mhsDenganCv->id}_{$jobAktif->id}_")) {
                    Storage::disk('public')->delete($snapshot);
                }
            }
        }
    }

    public function test_kartu_lowongan_tersimpan_menampilkan_periode_pendaftaran_deadline_dan_sisa_hari(): void
    {
        $mhs = $this->buatMahasiswa();
        $kategori = KategoriLowongan::factory()->bernama('Software & Data')->create();
        $penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Deadline Tracker']);

        $mulaiHariIni = now()->toDateString();
        $deadlineHariIni = now()->toDateString();
        $deadlineTigaHari = now()->addDays(3)->toDateString();
        $deadlineLewat = now()->subDay()->toDateString();

        $jobHariIni = Lowongan::factory()->magang()->create([
            'penyedia_id'               => $penyedia->id,
            'kategori_id'               => $kategori->id,
            'judul_posisi'              => 'Frontend Deadline Hari Ini',
            'tanggal_mulai_pendaftaran' => $mulaiHariIni,
            'tanggal_deadline'          => $deadlineHariIni,
            'status_aktif'              => true,
        ]);

        $jobTigaHari = Lowongan::factory()->freelance()->create([
            'penyedia_id'               => $penyedia->id,
            'kategori_id'               => $kategori->id,
            'judul_posisi'              => 'UI Designer Sisa Tiga Hari',
            'tanggal_mulai_pendaftaran' => $mulaiHariIni,
            'tanggal_deadline'          => $deadlineTigaHari,
            'status_aktif'              => true,
        ]);

        $jobKedaluwarsa = Lowongan::factory()->magang()->create([
            'penyedia_id'               => $penyedia->id,
            'kategori_id'               => $kategori->id,
            'judul_posisi'              => 'Backend Sudah Lewat Deadline',
            'tanggal_mulai_pendaftaran' => now()->subDays(10)->toDateString(),
            'tanggal_deadline'          => $deadlineLewat,
            'status_aktif'              => true,
        ]);

        $savedHariIni = LowonganTersimpan::create(['mahasiswa_id' => $mhs->id, 'lowongan_id' => $jobHariIni->id]);
        $savedTigaHari = LowonganTersimpan::create(['mahasiswa_id' => $mhs->id, 'lowongan_id' => $jobTigaHari->id]);
        $savedKedaluwarsa = LowonganTersimpan::create(['mahasiswa_id' => $mhs->id, 'lowongan_id' => $jobKedaluwarsa->id]);

        $this->browse(function (Browser $browser) use (
            $mhs,
            $savedHariIni,
            $savedTigaHari,
            $savedKedaluwarsa,
            $mulaiHariIni,
            $deadlineHariIni,
            $deadlineTigaHari,
            $deadlineLewat
        ) {
            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan-tersimpan')
                ->waitForText('Frontend Deadline Hari Ini', 10);

            $formatDiBrowser = function (string $tanggalIso) use ($browser): string {
                return (string) $browser->script(
                    "return new Date(" . json_encode($tanggalIso . 'T00:00:00+07:00') . ").toLocaleDateString('id-ID', {"
                    . "timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric'"
                    . "});"
                )[0];
            };

            $labelMulai = $formatDiBrowser($mulaiHariIni);
            $labelDeadlineHariIni = $formatDiBrowser($deadlineHariIni);
            $labelDeadlineTigaHari = $formatDiBrowser($deadlineTigaHari);
            $labelDeadlineLewat = $formatDiBrowser($deadlineLewat);

            $browser->assertSeeIn("#saved-item-{$savedHariIni->id}", "Mulai: {$labelMulai}")
                ->assertSeeIn("#saved-item-{$savedHariIni->id}", "Deadline: {$labelDeadlineHariIni}")
                ->assertSeeIn("#saved-item-{$savedHariIni->id}", 'Berakhir Hari Ini')
                ->assertSeeIn("#saved-item-{$savedTigaHari->id}", "Mulai: {$labelMulai}")
                ->assertSeeIn("#saved-item-{$savedTigaHari->id}", "Deadline: {$labelDeadlineTigaHari}")
                ->assertSeeIn("#saved-item-{$savedTigaHari->id}", 'Sisa 3 Hari')
                ->assertSeeIn("#saved-item-{$savedKedaluwarsa->id}", "Deadline: {$labelDeadlineLewat}")
                ->assertSeeIn("#saved-item-{$savedKedaluwarsa->id}", 'Lowongan Ditutup')
                ->assertDontSeeIn("#saved-item-{$savedKedaluwarsa->id}", 'Berakhir Hari Ini');
        });
    }
}
