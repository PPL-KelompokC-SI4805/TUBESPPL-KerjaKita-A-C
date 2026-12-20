<?php

namespace Tests\Browser;

use App\Models\KategoriLowongan;
use App\Models\Lowongan;
use App\Models\LowonganTersimpan;
use App\Models\PenyediaProfile;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * PBI-24: Menambahkan Tanggal Deadline Lowongan (serta periode pendaftaran & penutupan otomatis).
 */
class TanggalDeadlineLowonganTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function buatPenyediaDenganKategori(): array
    {
        $kategori = KategoriLowongan::factory()->bernama('Teknologi Informasi')->create();
        $penyedia = PenyediaProfileFactory::new()->create([
            'nama_organisasi' => 'PT Teknologi Nusantara',
        ]);

        return [$penyedia, $kategori];
    }

    /**
     * Mengisi input[type="date"] secara deterministik di Chrome (tidak bergantung locale OS)
     * serta memicu event change agar listener JS pada form ikut berjalan.
     */
    private function setInputTanggal(Browser $browser, string $selector, string $tanggalIso): void
    {
        $selectorJson = json_encode($selector);
        $tanggalJson = json_encode($tanggalIso);

        $browser->script(
            "const el = document.querySelector({$selectorJson});"
            . "el.value = {$tanggalJson};"
            . "el.dispatchEvent(new Event('input', { bubbles: true }));"
            . "el.dispatchEvent(new Event('change', { bubbles: true }));"
        );
    }

    /**
     * Mengisi field dasar form tambah lowongan selain tanggal pendaftaran.
     */
    private function isiFieldDasarTambahLowongan(
        Browser $browser,
        KategoriLowongan $kategori,
        string $judul = 'Backend Developer Intern'
    ): void {
        $browser->type('#judul_posisi', $judul)
            ->type('#nama_perusahaan', 'PT Karya Digital Mandiri')
            ->select('#kategori_id', (string) $kategori->id)
            ->select('#jenis_pekerjaan', 'magang')
            ->select('#tipe_lokasi', 'hybrid')
            ->type('#lokasi_kota', 'Bandung')
            ->type('#deskripsi', 'Membangun REST API menggunakan Laravel dan MySQL.')
            ->type('#persyaratan', 'Mahasiswa aktif yang memahami PHP dan SQL.')
            ->type('#kompensasi', '2500000');
    }

    public function test_halaman_tambah_lowongan_menampilkan_input_tanggal_pendaftaran_dan_deadline(): void
    {
        [$penyedia] = $this->buatPenyediaDenganKategori();
        $hariIni = now()->toDateString();
        $maksTigaBulan = now()->addMonthsNoOverflow(3)->toDateString();

        $this->browse(function (Browser $browser) use ($penyedia, $hariIni, $maksTigaBulan) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan/tambah')
                ->assertRouteIs('penyedia.lowongan.create')
                ->assertSee('Tanggal Mulai Pendaftaran')
                ->assertSee('Tanggal Akhir Pendaftaran')
                ->assertPresent('input[type="date"]#tanggal_mulai_pendaftaran[required]')
                ->assertPresent('input[type="date"]#tanggal_deadline[required]')
                ->assertAttribute('#tanggal_mulai_pendaftaran', 'min', $hariIni)
                ->assertAttribute('#tanggal_deadline', 'min', $hariIni)
                ->assertAttribute('#tanggal_deadline', 'max', $maksTigaBulan);
        });
    }

    public function test_mengubah_tanggal_mulai_memperbarui_min_dan_mereset_deadline_yang_lebih_awal(): void
    {
        [$penyedia] = $this->buatPenyediaDenganKategori();
        $hariIni = now()->toDateString();
        $duaHariLagi = now()->addDays(2)->toDateString();
        $limaHariLagi = now()->addDays(5)->toDateString();
        $maksLimaHariLagi = now()->addDays(5)->addMonthsNoOverflow(3)->toDateString();

        $this->browse(function (Browser $browser) use ($penyedia, $hariIni, $duaHariLagi, $limaHariLagi, $maksLimaHariLagi) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan/tambah');

            $this->setInputTanggal($browser, '#tanggal_mulai_pendaftaran', $hariIni);
            $this->setInputTanggal($browser, '#tanggal_deadline', $duaHariLagi);
            $browser->assertInputValue('#tanggal_deadline', $duaHariLagi);

            // Geser tanggal mulai melampaui deadline sebelumnya -> min & max berubah & deadline ter-reset
            $this->setInputTanggal($browser, '#tanggal_mulai_pendaftaran', $limaHariLagi);

            $browser->assertAttribute('#tanggal_deadline', 'min', $limaHariLagi)
                ->assertAttribute('#tanggal_deadline', 'max', $maksLimaHariLagi)
                ->assertInputValue('#tanggal_deadline', '');
        });
    }

    public function test_penyedia_dapat_menambah_lowongan_dengan_tanggal_mulai_dan_deadline(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $tanggalMulai = now()->toDateString();
        $tanggalDeadline = now()->addDays(14)->toDateString();

        $this->browse(function (Browser $browser) use ($penyedia, $kategori, $tanggalMulai, $tanggalDeadline) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan/tambah');

            $this->isiFieldDasarTambahLowongan($browser, $kategori, 'Backend Developer Intern');
            $this->setInputTanggal($browser, '#tanggal_mulai_pendaftaran', $tanggalMulai);
            $this->setInputTanggal($browser, '#tanggal_deadline', $tanggalDeadline);

            $browser->press('Simpan Lowongan')
                ->waitForRoute('penyedia.lowongan.index')
                ->assertRouteIs('penyedia.lowongan.index')
                ->assertSee('Lowongan berhasil ditambahkan.')
                ->assertSee('Backend Developer Intern');
        });

        $lowongan = Lowongan::where('penyedia_id', $penyedia->id)
            ->where('judul_posisi', 'Backend Developer Intern')
            ->first();

        $this->assertNotNull($lowongan);
        $this->assertSame($tanggalMulai, $lowongan->tanggal_mulai_pendaftaran?->toDateString());
        $this->assertSame($tanggalDeadline, $lowongan->tanggal_deadline?->toDateString());
        $this->assertTrue($lowongan->status_aktif);
    }

    public function test_penyedia_dapat_menambah_lowongan_dengan_deadline_sama_dengan_tanggal_mulai(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $tanggalSama = now()->addDays(3)->toDateString();

        $this->browse(function (Browser $browser) use ($penyedia, $kategori, $tanggalSama) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan/tambah');

            $this->isiFieldDasarTambahLowongan($browser, $kategori, 'QA Intern Sehari');
            $this->setInputTanggal($browser, '#tanggal_mulai_pendaftaran', $tanggalSama);
            $this->setInputTanggal($browser, '#tanggal_deadline', $tanggalSama);

            $browser->press('Simpan Lowongan')
                ->waitForRoute('penyedia.lowongan.index')
                ->assertSee('Lowongan berhasil ditambahkan.')
                ->assertSee('QA Intern Sehari');
        });

        $lowongan = Lowongan::where('judul_posisi', 'QA Intern Sehari')->first();
        $this->assertNotNull($lowongan);
        $this->assertSame($tanggalSama, $lowongan->tanggal_mulai_pendaftaran?->toDateString());
        $this->assertSame($tanggalSama, $lowongan->tanggal_deadline?->toDateString());
    }

    public function test_validasi_server_menolak_deadline_lebih_awal_dari_tanggal_mulai_saat_tambah(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $tanggalMulai = now()->addDays(5)->toDateString();
        $tanggalDeadline = now()->addDays(2)->toDateString();

        $this->browse(function (Browser $browser) use ($penyedia, $kategori, $tanggalMulai, $tanggalDeadline) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan/tambah');

            $this->isiFieldDasarTambahLowongan($browser, $kategori, 'Lowongan Tanggal Tidak Valid');
            $this->setInputTanggal($browser, '#tanggal_mulai_pendaftaran', $tanggalMulai);

            // Bypass HTML5 min/required constraint di DOM untuk menguji validasi server
            $browser->script([
                "document.getElementById('form-tambah-lowongan').noValidate = true;",
                "document.getElementById('tanggal_deadline').value = " . json_encode($tanggalDeadline) . ";",
            ]);

            $browser->press('Simpan Lowongan')
                ->waitForText('Periksa kembali data yang Anda masukkan:')
                ->assertRouteIs('penyedia.lowongan.create');
        });

        $this->assertDatabaseCount('lowongan', 0);
    }

    public function test_validasi_server_menolak_tanggal_mulai_di_masa_lalu_saat_tambah(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $kemarin = now()->subDay()->toDateString();
        $limaHariLagi = now()->addDays(5)->toDateString();

        $this->browse(function (Browser $browser) use ($penyedia, $kategori, $kemarin, $limaHariLagi) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan/tambah');

            $this->isiFieldDasarTambahLowongan($browser, $kategori, 'Lowongan Mulai Kemarin');

            $browser->script([
                "document.getElementById('form-tambah-lowongan').noValidate = true;",
                "document.getElementById('tanggal_mulai_pendaftaran').value = " . json_encode($kemarin) . ";",
                "document.getElementById('tanggal_deadline').value = " . json_encode($limaHariLagi) . ";",
            ]);

            $browser->press('Simpan Lowongan')
                ->waitForText('Periksa kembali data yang Anda masukkan:')
                ->assertRouteIs('penyedia.lowongan.create');
        });

        $this->assertDatabaseCount('lowongan', 0);
    }

    public function test_validasi_server_menolak_deadline_lebih_dari_tiga_bulan_saat_tambah(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $tanggalMulai = now()->toDateString();
        $lewatTigaBulan = now()->addMonthsNoOverflow(3)->addDay()->toDateString();

        $this->browse(function (Browser $browser) use ($penyedia, $kategori, $tanggalMulai, $lewatTigaBulan) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan/tambah');

            $this->isiFieldDasarTambahLowongan($browser, $kategori, 'Lowongan Deadline Terlalu Lama');
            $this->setInputTanggal($browser, '#tanggal_mulai_pendaftaran', $tanggalMulai);

            $browser->script([
                "document.getElementById('form-tambah-lowongan').noValidate = true;",
                "document.getElementById('tanggal_deadline').value = " . json_encode($lewatTigaBulan) . ";",
            ]);

            $browser->press('Simpan Lowongan')
                ->waitForText('Tanggal akhir pendaftaran maksimal 3 bulan setelah tanggal mulai pendaftaran.')
                ->assertRouteIs('penyedia.lowongan.create');
        });

        $this->assertDatabaseCount('lowongan', 0);
    }

    public function test_halaman_edit_menampilkan_nilai_tanggal_pendaftaran_dan_deadline_tersimpan(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $mulai = now()->addDay()->toDateString();
        $deadline = now()->addDays(10)->toDateString();
        $maksTigaBulan = now()->addDay()->addMonthsNoOverflow(3)->toDateString();

        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Frontend Developer Intern',
            'tanggal_mulai_pendaftaran' => $mulai,
            'tanggal_deadline' => $deadline,
        ]);

        $this->browse(function (Browser $browser) use ($penyedia, $lowongan, $mulai, $deadline, $maksTigaBulan) {
            $browser->loginAs($penyedia->user)
                ->visit("/penyedia/lowongan/{$lowongan->id}/edit")
                ->assertRouteIs('penyedia.lowongan.edit', ['id' => $lowongan->id])
                ->assertInputValue('#tanggal_mulai_pendaftaran', $mulai)
                ->assertInputValue('#tanggal_deadline', $deadline)
                ->assertAttribute('#tanggal_deadline', 'min', $mulai)
                ->assertAttribute('#tanggal_deadline', 'max', $maksTigaBulan);
        });
    }

    public function test_penyedia_dapat_memperbarui_tanggal_mulai_dan_deadline_lowongan(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Data Analyst Intern',
            'tanggal_mulai_pendaftaran' => now()->toDateString(),
            'tanggal_deadline' => now()->addDays(7)->toDateString(),
        ]);

        $mulaiBaru = now()->addDays(2)->toDateString();
        $deadlineBaru = now()->addDays(20)->toDateString();

        $this->browse(function (Browser $browser) use ($penyedia, $lowongan, $mulaiBaru, $deadlineBaru) {
            $browser->loginAs($penyedia->user)
                ->visit("/penyedia/lowongan/{$lowongan->id}/edit");

            $this->setInputTanggal($browser, '#tanggal_mulai_pendaftaran', $mulaiBaru);
            $this->setInputTanggal($browser, '#tanggal_deadline', $deadlineBaru);

            $browser->press('Simpan Perubahan →')
                ->waitForRoute('penyedia.lowongan.show', ['id' => $lowongan->id])
                ->assertSee('Lowongan berhasil diperbarui.');
        });

        $fresh = $lowongan->fresh();
        $this->assertSame($mulaiBaru, $fresh->tanggal_mulai_pendaftaran?->toDateString());
        $this->assertSame($deadlineBaru, $fresh->tanggal_deadline?->toDateString());
    }

    public function test_form_edit_menampilkan_peringatan_alert_jika_deadline_lebih_awal_dari_tanggal_mulai(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $mulaiAwal = now()->addDays(5)->toDateString();
        $deadlineAwal = now()->addDays(10)->toDateString();
        $deadlineLebihAwal = now()->addDays(2)->toDateString();

        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'UI/UX Designer Intern',
            'tanggal_mulai_pendaftaran' => $mulaiAwal,
            'tanggal_deadline' => $deadlineAwal,
        ]);

        $this->browse(function (Browser $browser) use ($penyedia, $lowongan, $deadlineLebihAwal) {
            $browser->loginAs($penyedia->user)
                ->visit("/penyedia/lowongan/{$lowongan->id}/edit");

            // Bypass HTML5 min agar handler submit JS pada form-edit-lowongan terpanggil
            $browser->script([
                "document.getElementById('form-edit-lowongan').noValidate = true;",
                "document.getElementById('tanggal_deadline').value = " . json_encode($deadlineLebihAwal) . ";",
            ]);

            $browser->press('Simpan Perubahan →')
                ->waitForDialog()
                ->assertDialogOpened('Tanggal akhir pendaftaran tidak boleh lebih awal dari tanggal mulai pendaftaran.')
                ->acceptDialog()
                ->assertRouteIs('penyedia.lowongan.edit', ['id' => $lowongan->id]);
        });

        $this->assertSame($deadlineAwal, $lowongan->fresh()->tanggal_deadline?->toDateString());
    }

    public function test_form_edit_menampilkan_peringatan_alert_jika_deadline_lebih_dari_tiga_bulan(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $mulaiAwal = now()->toDateString();
        $deadlineAwal = now()->addDays(10)->toDateString();
        $lewatTigaBulan = now()->addMonthsNoOverflow(3)->addDay()->toDateString();

        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Product Manager Intern',
            'tanggal_mulai_pendaftaran' => $mulaiAwal,
            'tanggal_deadline' => $deadlineAwal,
        ]);

        $this->browse(function (Browser $browser) use ($penyedia, $lowongan, $lewatTigaBulan) {
            $browser->loginAs($penyedia->user)
                ->visit("/penyedia/lowongan/{$lowongan->id}/edit");

            $browser->script([
                "document.getElementById('form-edit-lowongan').noValidate = true;",
                "document.getElementById('tanggal_deadline').value = " . json_encode($lewatTigaBulan) . ";",
            ]);

            $browser->press('Simpan Perubahan →')
                ->waitForDialog()
                ->assertDialogOpened('Tanggal akhir pendaftaran maksimal 3 bulan setelah tanggal mulai pendaftaran.')
                ->acceptDialog()
                ->assertRouteIs('penyedia.lowongan.edit', ['id' => $lowongan->id]);
        });

        $this->assertSame($deadlineAwal, $lowongan->fresh()->tanggal_deadline?->toDateString());
    }

    public function test_mahasiswa_tervalidasi_periode_pendaftaran_dan_deadline_saat_melamar(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $cvPath = 'cv/dusk_pbi24_test.pdf';
        Storage::disk('public')->put($cvPath, '%PDF-1.4 dummy cv for dusk test');

        $mhs = MahasiswaProfileFactory::new()->lengkap()->create([
            'cv_file_path' => $cvPath,
        ]);

        $lowongan = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Software Engineer Intern',
            'tanggal_mulai_pendaftaran' => now()->addDay()->toDateString(),
            'tanggal_deadline' => now()->addDays(10)->toDateString(),
            'status_aktif' => true,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($mhs, $lowongan) {
                // 1. Sebelum tanggal mulai pendaftaran -> ditolak dengan pesan belum dibuka
                $browser->loginAs($mhs->user)
                    ->visit('/mahasiswa/lowongan')
                    ->waitForTextIn('#detailJobTitle', 'Software Engineer Intern')
                    ->click('#btnApplyNow')
                    ->waitUntil('!document.getElementById("applyJobModal").classList.contains("hidden")')
                    ->type('#applySuratLamaran', 'Saya siap berkontribusi.')
                    ->click('#btnSubmitApplyModal')
                    ->waitUntil('!document.getElementById("toastNotification").classList.contains("hidden")')
                    ->assertSeeIn('#toastMessage', 'Pendaftaran lowongan ini belum dibuka.');

                // 2. Setelah melewati tanggal deadline -> otomatis ditutup & tidak tampil di daftar aktif mahasiswa
                $lowongan->update([
                    'tanggal_mulai_pendaftaran' => now()->subDays(10)->toDateString(),
                    'tanggal_deadline' => now()->subDay()->toDateString(),
                ]);

                $browser->visit('/mahasiswa/lowongan')
                    ->waitForText('Menampilkan 0 lowongan aktif untuk mahasiswa')
                    ->assertDontSee('Software Engineer Intern');

                $this->assertFalse($lowongan->fresh()->status_aktif);

                // 3. Dalam rentang tanggal mulai s/d deadline & aktif -> berhasil terkirim
                $lowongan->refresh()->update([
                    'tanggal_mulai_pendaftaran' => now()->toDateString(),
                    'tanggal_deadline' => now()->addDays(5)->toDateString(),
                    'status_aktif' => true,
                ]);

                $browser->visit('/mahasiswa/lowongan')
                    ->waitForTextIn('#detailJobTitle', 'Software Engineer Intern')
                    ->click('#btnApplyNow')
                    ->waitUntil('!document.getElementById("applyJobModal").classList.contains("hidden")')
                    ->type('#applySuratLamaran', 'Lamaran dalam periode aktif.')
                    ->click('#btnSubmitApplyModal')
                    ->waitUntil('!document.getElementById("toastNotification").classList.contains("hidden")')
                    ->assertSeeIn('#toastTitle', 'Lamaran Terkirim');
            });

            $this->assertDatabaseHas('lamaran', [
                'mahasiswa_id' => $mhs->id,
                'lowongan_id' => $lowongan->id,
                'status_lamaran' => 'Terkirim',
            ]);
        } finally {
            Storage::disk('public')->delete($cvPath);
            Storage::disk('public')->deleteDirectory('lamaran_cv');
        }
    }

    public function test_lowongan_melewati_deadline_ditutup_otomatis_saat_halaman_penyedia_dibuka(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();

        $expired = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Lowongan Kedaluwarsa',
            'tanggal_mulai_pendaftaran' => now()->subDays(10)->toDateString(),
            'tanggal_deadline' => now()->subDay()->toDateString(),
            'status_aktif' => true,
        ]);

        $masihAktif = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Lowongan Masih Aktif',
            'tanggal_mulai_pendaftaran' => now()->toDateString(),
            'tanggal_deadline' => now()->addDays(5)->toDateString(),
            'status_aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->assertSee('Lowongan Kedaluwarsa')
                ->assertSee('Lowongan Masih Aktif');

            $statusKedaluwarsa = $browser->script(
                "return Array.from(document.querySelectorAll('tbody tr'))"
                . ".find(tr => tr.innerText.includes('Lowongan Kedaluwarsa'))?.innerText ?? '';"
            )[0];

            $statusMasihAktif = $browser->script(
                "return Array.from(document.querySelectorAll('tbody tr'))"
                . ".find(tr => tr.innerText.includes('Lowongan Masih Aktif'))?.innerText ?? '';"
            )[0];

            $this->assertStringContainsString('Ditutup', $statusKedaluwarsa);
            $this->assertStringContainsString('Aktif', $statusMasihAktif);
        });

        $this->assertFalse($expired->fresh()->status_aktif);
        $this->assertTrue($masihAktif->fresh()->status_aktif);
    }

    public function test_command_tutup_lowongan_kedaluwarsa_menutup_lowongan_lewat_deadline(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();

        $expired = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Lowongan Command Kedaluwarsa',
            'tanggal_mulai_pendaftaran' => now()->subDays(10)->toDateString(),
            'tanggal_deadline' => now()->subDay()->toDateString(),
            'status_aktif' => true,
        ]);

        Artisan::call('app:tutup-lowongan-kedaluwarsa');

        $this->assertFalse($expired->fresh()->status_aktif);
    }

    public function test_halaman_daftar_dan_detail_penyedia_menampilkan_periode_pendaftaran_dan_deadline(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $mulai = now()->addDay();
        $deadline = now()->addDays(15);

        $lowonganLengkap = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Cloud Engineer Intern',
            'tanggal_mulai_pendaftaran' => $mulai->toDateString(),
            'tanggal_deadline' => $deadline->toDateString(),
            'status_aktif' => true,
        ]);

        $lowonganTanpaTanggal = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'Lowongan Tanpa Periode',
            'tanggal_mulai_pendaftaran' => null,
            'tanggal_deadline' => null,
            'status_aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($penyedia, $lowonganLengkap, $lowonganTanpaTanggal, $mulai, $deadline) {
            $mulaiPendek = $mulai->copy()->locale('id')->translatedFormat('d M Y');
            $deadlinePendek = $deadline->copy()->locale('id')->translatedFormat('d M Y');
            $mulaiPanjang = $mulai->copy()->locale('id')->translatedFormat('d F Y');
            $deadlinePanjang = $deadline->copy()->locale('id')->translatedFormat('d F Y');

            $browser->loginAs($penyedia->user)
                ->visit('/penyedia/lowongan')
                ->assertSee('PERIODE PENDAFTARAN')
                ->assertSee('Cloud Engineer Intern')
                ->assertSee('Mulai: ' . $mulaiPendek)
                ->assertSee('Deadline: ' . $deadlinePendek)
                ->assertSee('Lowongan Tanpa Periode')
                ->assertSee('Mulai: -')
                ->assertSee('Deadline: -')
                ->visit("/penyedia/lowongan/{$lowonganLengkap->id}")
                ->assertSee('Periode Pendaftaran')
                ->assertSee('Tanggal Mulai Pendaftaran')
                ->assertSee('Tanggal Deadline')
                ->assertSee($mulaiPanjang)
                ->assertSee($deadlinePanjang)
                ->visit("/penyedia/lowongan/{$lowonganTanpaTanggal->id}")
                ->assertSee('Periode Pendaftaran')
                ->assertSee('Belum ditentukan');
        });
    }

    public function test_halaman_eksplorasi_mahasiswa_menampilkan_tanggal_mulai_dan_deadline_pada_kartu_dan_detail(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $mhs = MahasiswaProfileFactory::new()->lengkap()->create();

        $mulai = now()->toDateString();
        $deadline = now()->addDays(12)->toDateString();
        $deadlineTanpaMulai = now()->addDays(20)->toDateString();

        $lowonganLengkap = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'DevOps Engineer Intern',
            'tanggal_mulai_pendaftaran' => $mulai,
            'tanggal_deadline' => $deadline,
            'status_aktif' => true,
        ]);

        $lowonganTanpaMulai = Lowongan::factory()->create([
            'penyedia_id' => $penyedia->id,
            'kategori_id' => $kategori->id,
            'judul_posisi' => 'System Analyst Intern',
            'tanggal_mulai_pendaftaran' => null,
            'tanggal_deadline' => $deadlineTanpaMulai,
            'status_aktif' => true,
        ]);

        $this->browse(function (Browser $browser) use ($mhs, $lowonganLengkap, $lowonganTanpaMulai, $mulai, $deadline, $deadlineTanpaMulai) {
            $browser->loginAs($mhs->user)
                ->visit('/mahasiswa/lowongan')
                ->waitForText('DevOps Engineer Intern', 10);

            $formatDiBrowser = function (string $tanggalIso) use ($browser): string {
                return (string) $browser->script(
                    "return new Date(" . json_encode($tanggalIso . 'T00:00:00+07:00') . ").toLocaleDateString('id-ID', {"
                    . "timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric'"
                    . "});"
                )[0];
            };

            $labelMulai = $formatDiBrowser($mulai);
            $labelDeadline = $formatDiBrowser($deadline);
            $labelDeadlineKedua = $formatDiBrowser($deadlineTanpaMulai);

            $browser->click("#job-card-{$lowonganLengkap->id}")
                ->waitForTextIn('#detailJobTitle', 'DevOps Engineer Intern')
                ->assertSeeIn("#job-card-{$lowonganLengkap->id}", "Mulai: {$labelMulai}")
                ->assertSeeIn("#job-card-{$lowonganLengkap->id}", "Deadline: {$labelDeadline}")
                ->assertSeeIn('#detailTanggalMulai', $labelMulai)
                ->assertSeeIn('#detailTanggalDeadline', $labelDeadline)
                ->click("#job-card-{$lowonganTanpaMulai->id}")
                ->waitForTextIn('#detailJobTitle', 'System Analyst Intern')
                ->assertSeeIn("#job-card-{$lowonganTanpaMulai->id}", 'Mulai: -')
                ->assertSeeIn("#job-card-{$lowonganTanpaMulai->id}", "Deadline: {$labelDeadlineKedua}")
                ->assertSeeIn('#detailTanggalMulai', 'Belum ditentukan')
                ->assertSeeIn('#detailTanggalDeadline', $labelDeadlineKedua);
        });
    }

    /**
     * Memastikan lowongan yang tanggal mulai pendaftarannya di masa depan menampilkan
     * status "Belum Dibuka" yang berbeda dari lowongan aktif di dashboard, daftar lowongan,
     * dan halaman lowongan tersimpan mahasiswa.
     */
    public function test_pelamar_melihat_status_belum_dibuka_berbeda_dengan_lowongan_aktif(): void
    {
        [$penyedia, $kategori] = $this->buatPenyediaDenganKategori();
        $mahasiswa = MahasiswaProfileFactory::new()->lengkap()->create();

        $tanggalMulaiDepan = now()->addDays(5)->toDateString();
        $tanggalDeadlineDepan = now()->addDays(30)->toDateString();

        $lowonganBelumDibuka = Lowongan::factory()->create([
            'penyedia_id'               => $penyedia->id,
            'kategori_id'               => $kategori->id,
            'judul_posisi'              => 'Mobile Engineer Intern (Belum Dibuka)',
            'tanggal_mulai_pendaftaran' => $tanggalMulaiDepan,
            'tanggal_deadline'          => $tanggalDeadlineDepan,
            'status_aktif'              => true,
        ]);

        $lowonganAktif = Lowongan::factory()->create([
            'penyedia_id'               => $penyedia->id,
            'kategori_id'               => $kategori->id,
            'judul_posisi'              => 'Backend Engineer Intern (Aktif)',
            'tanggal_mulai_pendaftaran' => now()->subDay()->toDateString(),
            'tanggal_deadline'          => $tanggalDeadlineDepan,
            'status_aktif'              => true,
        ]);

        LowonganTersimpan::create([
            'mahasiswa_id' => $mahasiswa->id,
            'lowongan_id'  => $lowonganBelumDibuka->id,
        ]);

        LowonganTersimpan::create([
            'mahasiswa_id' => $mahasiswa->id,
            'lowongan_id'  => $lowonganAktif->id,
        ]);

        $this->browse(function (Browser $browser) use ($mahasiswa, $lowonganBelumDibuka, $lowonganAktif) {
            // 1. Dashboard Mahasiswa membedakan badge dan tombol aksi
            $browser->loginAs($mahasiswa->user)
                ->visit('/dashboard')
                ->waitFor('@list-lowongan-terbaru')
                ->assertSeeIn("div[data-lowongan-id=\"{$lowonganBelumDibuka->id}\"]", 'Belum Dibuka')
                ->assertSeeIn("div[data-lowongan-id=\"{$lowonganBelumDibuka->id}\"]", 'Lihat Detail →')
                ->assertSeeIn("div[data-lowongan-id=\"{$lowonganAktif->id}\"]", 'Pendaftaran Aktif')
                ->assertSeeIn("div[data-lowongan-id=\"{$lowonganAktif->id}\"]", 'Lihat Detail / Lamar →')

                // 2. Halaman Eksplorasi Lowongan Mahasiswa membedakan kartu dan panel detail
                ->visit('/mahasiswa/lowongan')
                ->waitFor("#job-card-{$lowonganBelumDibuka->id}")
                ->waitFor("#job-card-{$lowonganAktif->id}")
                ->assertSeeIn("#job-card-{$lowonganBelumDibuka->id}", 'Belum Dibuka')
                ->assertDontSeeIn("#job-card-{$lowonganAktif->id}", 'Belum Dibuka')
                ->assertSeeIn("#job-card-{$lowonganAktif->id}", 'Aktif')
                ->click("#job-card-{$lowonganBelumDibuka->id}")
                ->waitForTextIn('#detailJobTitle', 'Mobile Engineer Intern (Belum Dibuka)')
                ->assertSeeIn('#detailStatusText', 'Belum Dibuka')
                ->assertSeeIn('#btnApplyNowText', 'Pendaftaran Belum Dibuka')
                ->click("#job-card-{$lowonganAktif->id}")
                ->waitForTextIn('#detailJobTitle', 'Backend Engineer Intern (Aktif)')
                ->assertSeeIn('#detailStatusText', 'Pendaftaran Aktif')
                ->assertSeeIn('#btnApplyNowText', 'Ajukan Lamaran Sekarang')

                // 3. Halaman Lowongan Tersimpan membedakan status & menonaktifkan tombol lamar
                ->visit('/mahasiswa/lowongan-tersimpan')
                ->waitFor("#saved-item-{$lowonganBelumDibuka->id}")
                ->waitFor("#saved-item-{$lowonganAktif->id}")
                ->assertSeeIn("#saved-item-{$lowonganBelumDibuka->id}", 'Belum Dibuka')
                ->assertSeeIn("#saved-item-{$lowonganBelumDibuka->id} button[disabled]", 'Belum Dibuka')
                ->assertSeeIn("#saved-item-{$lowonganAktif->id}", 'Pendaftaran Aktif')
                ->assertSeeIn("#saved-item-{$lowonganAktif->id}", 'Ajukan Lamaran');
        });
    }
}
