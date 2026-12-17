<?php

namespace Tests\Browser;

use App\Models\KategoriLowongan;
use App\Models\Lowongan;
use App\Models\MahasiswaProfile;
use App\Models\PenyediaProfile;
use App\Models\User;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Laravel Dusk Browser Automation Test untuk seluruh PBI Renjiro:
 * - PBI-04 (F-04): Melihat Profil Mahasiswa
 * - PBI-05 (F-05): Mengubah Profil Mahasiswa & Skill Tags
 * - PBI-06 (F-06): Unggah & Hapus CV PDF
 * - PBI-22: Sinkronisasi Preferensi Keahlian & Ketersediaan Waktu ke Pencarian Lowongan
 *           serta Validasi Kelengkapan Profil Wajib Sebelum Melamar
 */
class ProfilDanSinkronisasiPbi22Test extends DuskTestCase
{
    /** @var list<User> */
    private array $createdUsers = [];

    /** @var list<Lowongan> */
    private array $createdLowongan = [];

    /** @var list<string> */
    private array $createdTempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdLowongan as $lowongan) {
            $lowongan->delete();
        }

        foreach ($this->createdUsers as $user) {
            $profile = $user->mahasiswaProfile;
            if ($profile && $profile->cv_file_path) {
                Storage::disk('public')->delete($profile->cv_file_path);
            }
            $user->tokens()->delete();
            $user->delete();
        }

        foreach ($this->createdTempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    private function buatMahasiswaSementara(array $profileAttributes = []): User
    {
        $suffix = Str::lower(Str::random(8));
        $user = User::create([
            'name'     => 'Dusk Mahasiswa ' . $suffix,
            'email'    => "dusk.mhs.{$suffix}@kerjakita.test",
            'password' => bcrypt('password123'),
            'role'     => 'mahasiswa',
        ]);

        MahasiswaProfile::create(array_merge([
            'user_id'      => $user->id,
            'nama_lengkap' => $user->name,
        ], $profileAttributes));

        $this->createdUsers[] = $user;

        return $user;
    }

    private function buatFilePdfSementara(): string
    {
        $path = storage_path('app/dusk_cv_' . Str::random(8) . '.pdf');
        file_put_contents($path, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->createdTempFiles[] = $path;

        return $path;
    }

    /**
     * PBI-04 & PBI-05: Mahasiswa dapat melihat profil dan memperbarui data diri,
     * akademik, keahlian (skill tags), serta ketersediaan waktu kerja.
     */
    public function test_pbi04_dan_pbi05_lihat_dan_ubah_profil_mahasiswa(): void
    {
        $user = $this->buatMahasiswaSementara();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/mahasiswa/profil')
                ->waitFor('#profileContent', 10)
                ->assertInputValue('#nama_lengkap', $user->name)
                ->assertSee('Profil Wajib Belum Lengkap untuk Melamar')
                ->type('#nim', '102022400199')
                ->type('#universitas', 'Telkom University')
                ->type('#program_studi', 'Sistem Informasi')
                ->type('#domisili', 'Bandung')
                ->type('#ketersediaan_waktu', '20 jam/minggu')
                ->type('#skillInput', 'React, Tailwind')
                ->press('Tambah')
                ->press('#btnSaveProfile')
                ->waitFor('#alertContainer', 10)
                ->assertSeeIn('#alertContainer', 'berhasil diperbarui')
                ->assertSeeIn('#readinessBadge', '6/7');
        });
    }

    /**
     * PBI-06: Mahasiswa dapat mengunggah CV PDF dan menghapusnya kembali
     * dengan modal konfirmasi.
     */
    public function test_pbi06_unggah_dan_hapus_cv_pdf(): void
    {
        $user    = $this->buatMahasiswaSementara();
        $pdfPath = $this->buatFilePdfSementara();

        $this->browse(function (Browser $browser) use ($user, $pdfPath) {
            $browser->loginAs($user)
                ->visit('/mahasiswa/profil')
                ->waitFor('#profileContent', 10);

            // Kirim path file langsung ke input file lokal agar tidak bergantung pada ekstensi ZipArchive PHP
            $browser->driver->findElement(WebDriverBy::id('cvFileInput'))->sendKeys($pdfPath);

            $browser->waitFor('#cvActiveState', 10)
                ->assertSeeIn('#cvActiveState', 'CV Aktif & Siap Digunakan')
                ->press('Hapus CV')
                ->waitFor('#deleteCvModal', 5)
                ->press('#btnConfirmDeleteCv')
                ->waitFor('#cvEmptyState', 10)
                ->assertSeeIn('#cvEmptyState', 'Unggah Berkas CV Anda');
        });
    }

    /**
     * PBI-22: Sistem menampilkan banner peringatan & memblokir modal melamar saat
     * profil wajib belum lengkap, lalu menampilkan indikator kecocokan keahlian &
     * jam kerja serta membuka akses melamar setelah profil lengkap.
     */
    public function test_pbi22_indikator_kecocokan_dan_validasi_profil_wajib_sebelum_melamar(): void
    {
        $suffix = Str::lower(Str::random(6));

        $kategori = KategoriLowongan::firstOrCreate(
            ['slug' => 'software-data'],
            ['nama_kategori' => 'Software & Data']
        );

        $penyediaUser = User::create([
            'name'     => 'PT Dusk Mitra ' . $suffix,
            'email'    => "dusk.mitra.{$suffix}@kerjakita.test",
            'password' => bcrypt('password123'),
            'role'     => 'penyedia',
        ]);
        $this->createdUsers[] = $penyediaUser;

        $penyediaProfile = PenyediaProfile::create([
            'user_id'         => $penyediaUser->id,
            'nama_organisasi' => $penyediaUser->name,
            'bidang_usaha'    => 'Teknologi',
            'kota'            => 'Bandung',
        ]);

        $judulLowongan = 'Frontend Developer Dusk ' . $suffix;
        $lowongan = Lowongan::create([
            'penyedia_id'     => $penyediaProfile->id,
            'kategori_id'     => $kategori->id,
            'judul_posisi'    => $judulLowongan,
            'jenis_pekerjaan' => 'magang',
            'tipe_lokasi'     => 'hybrid',
            'lokasi_kota'     => 'Bandung',
            'waktu_kerja'     => '15-20 Jam/Minggu',
            'deskripsi'       => 'Mengembangkan antarmuka web modern menggunakan React dan Tailwind CSS.',
            'persyaratan'     => 'Mahasiswa aktif yang menguasai React dan Tailwind.',
            'kompensasi'      => 'Rp 3.500.000 / bln',
            'status_aktif'    => true,
        ]);
        $this->createdLowongan[] = $lowongan;

        $mahasiswaUser = $this->buatMahasiswaSementara([
            'nim'                => '102022400199',
            'universitas'        => 'Telkom University',
            'program_studi'      => 'Sistem Informasi',
            'keahlian'           => null,
            'ketersediaan_waktu' => '20 jam/minggu',
            'cv_file_path'       => null,
        ]);

        $this->browse(function (Browser $browser) use ($mahasiswaUser, $judulLowongan, $suffix) {
            // 1. Kondisi profil wajib BELUM lengkap -> banner kuning muncul & tombol kirim di modal terkunci
            $browser->loginAs($mahasiswaUser)
                ->visit('/mahasiswa/lowongan')
                ->waitFor('#profileWarningBanner', 10)
                ->assertSeeIn('#profileWarningBanner', 'Profil Wajib Anda Belum Lengkap')
                ->type('#searchInput', $judulLowongan)
                ->press('Cari Peluang')
                ->waitForText($judulLowongan, 10)
                ->waitFor('#detailContent', 10)
                ->press('#btnApplyNow')
                ->waitFor('#applyJobModal', 5)
                ->assertVisible('#applyProfileIncompleteBox')
                ->assertDisabled('#btnSubmitApplyModal');

            // 2. Lengkapi keahlian & CV lalu verifikasi kecocokan muncul dan tombol lamar aktif
            $cvPath = "cv/dusk_cv_{$suffix}.pdf";
            Storage::disk('public')->put($cvPath, '%PDF-1.4 dummy');
            $mahasiswaUser->mahasiswaProfile()->update([
                'keahlian'     => 'React, Tailwind',
                'cv_file_path' => $cvPath,
            ]);

            $browser->visit('/mahasiswa/lowongan')
                ->type('#searchInput', $judulLowongan)
                ->press('Cari Peluang')
                ->waitForText($judulLowongan, 10)
                ->waitFor('#detailMatchSummary', 10)
                ->assertSeeIn('#detailSkillMatchBadge', '2 keahlian cocok')
                ->assertSeeIn('#detailWaktuMatchBadge', 'Jam kerja sesuai')
                ->press('#btnApplyNow')
                ->waitFor('#applyJobModal', 5)
                ->assertEnabled('#btnSubmitApplyModal');
        });
    }
}
