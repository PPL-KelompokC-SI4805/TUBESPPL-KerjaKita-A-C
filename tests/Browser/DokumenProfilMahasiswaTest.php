<?php

namespace Tests\Browser;

use App\Models\MahasiswaProfile;
use App\Models\User;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Laravel Dusk Browser Test untuk PBI-19 (F-19) milik Ilham:
 * Dokumen pendukung profil mahasiswa, yaitu Transkrip Nilai (PDF)
 * dan Tautan Portofolio / GitHub / LinkedIn.
 */
class DokumenProfilMahasiswaTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** @var list<string> */
    private array $fileSementara = [];

    protected function tearDown(): void
    {
        // Hapus berkas transkrip yang terunggah selama test
        foreach (MahasiswaProfile::whereNotNull('transkrip_file_path')->pluck('transkrip_file_path') as $path) {
            Storage::disk('public')->delete($path);
        }

        foreach ($this->fileSementara as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    private function buatMahasiswa(array $profil = []): User
    {
        $user = User::factory()->create([
            'name'  => 'Ilham Ramadhan',
            'email' => 'dusk.pbi19.' . Str::lower(Str::random(8)) . '@kerjakita.test',
            'role'  => 'mahasiswa',
        ]);
        $user->mahasiswaProfile()->create(array_merge(['nama_lengkap' => 'Ilham Ramadhan'], $profil));

        return $user;
    }

    private function buatFile(string $ekstensi, string $isi): string
    {
        $path = storage_path('app/dusk_pbi19_' . Str::random(8) . '.' . $ekstensi);
        file_put_contents($path, $isi);
        $this->fileSementara[] = $path;

        return $path;
    }

    private function buatPdf(): string
    {
        return $this->buatFile('pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    /** Kirim path file langsung ke input file tersembunyi (tanpa membuka dialog). */
    private function pilihFile(Browser $browser, string $inputId, string $path): void
    {
        $browser->driver->findElement(WebDriverBy::id($inputId))->sendKeys($path);
    }

    private function bukaProfil(Browser $browser, User $user): Browser
    {
        return $browser->loginAs($user)
            ->visit('/mahasiswa/profil')
            ->waitFor('#profileContent', 10);
    }

    // ───────────────────────────── Transkrip Nilai ─────────────────────────────

    public function test_pbi19_unggah_lalu_hapus_transkrip_nilai_pdf(): void
    {
        $user = $this->buatMahasiswa();
        $pdf  = $this->buatPdf();

        $this->browse(function (Browser $browser) use ($user, $pdf) {
            $this->bukaProfil($browser, $user)
                ->assertSeeIn('#transkripEmptyState', 'Unggah Transkrip Nilai');

            $this->pilihFile($browser, 'transkripFileInput', $pdf);

            $browser->waitFor('#transkripActiveState', 10)
                ->assertSeeIn('#transkripActiveState', 'Transkrip Terunggah & Aktif')
                ->assertSeeIn('#alertContainer', 'File Transkrip Nilai berhasil diunggah!')
                ->assertAttributeContains('#btnViewTranskrip', 'href', '/storage/transkrip/');

            $path = $user->mahasiswaProfile->fresh()->transkrip_file_path;
            $this->assertNotNull($path, 'Path transkrip harus tersimpan di database');
            $this->assertTrue(Storage::disk('public')->exists($path), 'Berkas transkrip harus tersimpan di storage');

            $browser->press('Hapus Transkrip')
                ->waitFor('#deleteTranskripModal', 5)
                ->assertSee('Hapus Transkrip Nilai?')
                ->press('#btnConfirmDeleteTranskrip')
                ->waitFor('#transkripEmptyState', 10)
                ->assertSeeIn('#alertContainer', 'File Transkrip Nilai berhasil dihapus dari sistem.')
                ->assertSeeIn('#transkripEmptyState', 'Unggah Transkrip Nilai');

            $this->assertNull($user->mahasiswaProfile->fresh()->transkrip_file_path);
            $this->assertFalse(Storage::disk('public')->exists($path), 'Berkas transkrip harus ikut terhapus');
        });
    }

    public function test_pbi19_batal_menghapus_transkrip_tetap_menyimpan_berkas(): void
    {
        $user = $this->buatMahasiswa();
        $pdf  = $this->buatPdf();

        $this->browse(function (Browser $browser) use ($user, $pdf) {
            $this->bukaProfil($browser, $user);
            $this->pilihFile($browser, 'transkripFileInput', $pdf);

            $browser->waitFor('#transkripActiveState', 10)
                ->press('Hapus Transkrip')
                ->waitFor('#deleteTranskripModal', 5)
                ->click('#deleteTranskripModal button[onclick="closeDeleteTranskripModal()"]')
                ->waitUntilMissing('#deleteTranskripModal', 5)
                ->assertVisible('#transkripActiveState');
        });

        $this->assertNotNull($user->mahasiswaProfile->fresh()->transkrip_file_path);
    }

    public function test_pbi19_transkrip_selain_pdf_ditolak(): void
    {
        $user = $this->buatMahasiswa();
        $txt  = $this->buatFile('txt', 'ini bukan transkrip');

        $this->browse(function (Browser $browser) use ($user, $txt) {
            $this->bukaProfil($browser, $user);
            $this->pilihFile($browser, 'transkripFileInput', $txt);

            $browser->waitFor('#alertContainer', 5)
                ->assertSeeIn('#alertContainer', 'Transkrip Nilai wajib berformat PDF')
                ->assertVisible('#transkripEmptyState')
                ->assertMissing('#transkripActiveState');
        });

        $this->assertNull($user->mahasiswaProfile->fresh()->transkrip_file_path);
    }

    // ─────────────────────────── Tautan Portofolio ───────────────────────────

    public function test_pbi19_simpan_tautan_portofolio_dan_tetap_ada_setelah_dimuat_ulang(): void
    {
        $user = $this->buatMahasiswa();
        $url  = 'https://github.com/ilhamramadhan11';

        $this->browse(function (Browser $browser) use ($user, $url) {
            $this->bukaProfil($browser, $user)
                ->assertMissing('#previewPortfolioLink')
                ->type('#portfolio_url', $url)
                // Tautan pratinjau muncul begitu URL valid diketik
                ->waitFor('#previewPortfolioLink', 5)
                ->assertAttribute('#previewPortfolioLink', 'href', $url)
                ->press('#btnSaveProfile')
                ->waitForTextIn('#alertContainer', 'berhasil diperbarui', 10)
                ->refresh()
                ->waitFor('#profileContent', 10)
                ->assertInputValue('#portfolio_url', $url)
                ->assertVisible('#previewPortfolioLink');
        });

        $this->assertSame($url, $user->mahasiswaProfile->fresh()->portfolio_url);
    }

    public function test_pbi19_tautan_tanpa_https_tidak_dianggap_valid(): void
    {
        $user = $this->buatMahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->bukaProfil($browser, $user)
                ->type('#portfolio_url', 'github.com/ilhamramadhan11')
                ->assertMissing('#previewPortfolioLink');

            // Input bertipe url menolak alamat tanpa skema http(s)://
            $valid = $browser->script("return document.getElementById('portfolio_url').checkValidity();")[0];
            $this->assertFalse($valid);

            $browser->press('#btnSaveProfile')->pause(1000);
        });

        $this->assertNull($user->mahasiswaProfile->fresh()->portfolio_url, 'Tautan tidak valid tidak boleh tersimpan');
    }

    public function test_pbi19_mengosongkan_tautan_portofolio_menghapusnya_dari_profil(): void
    {
        $user = $this->buatMahasiswa(['portfolio_url' => 'https://linkedin.com/in/ilham']);

        $this->browse(function (Browser $browser) use ($user) {
            $this->bukaProfil($browser, $user)
                ->assertInputValue('#portfolio_url', 'https://linkedin.com/in/ilham')
                ->clear('#portfolio_url')
                ->keys('#portfolio_url', ' ', '{backspace}')
                ->assertMissing('#previewPortfolioLink')
                ->press('#btnSaveProfile')
                ->waitForTextIn('#alertContainer', 'berhasil diperbarui', 10);
        });

        $this->assertNull($user->mahasiswaProfile->fresh()->portfolio_url);
    }

    // ──────────────────── Integrasi dengan Dashboard (PBI-20) ────────────────────

    public function test_pbi19_transkrip_dan_portofolio_tercatat_lengkap_di_dashboard(): void
    {
        $user = $this->buatMahasiswa();
        $pdf  = $this->buatPdf();

        $this->browse(function (Browser $browser) use ($user, $pdf) {
            $this->bukaProfil($browser, $user);
            $this->pilihFile($browser, 'transkripFileInput', $pdf);

            $browser->waitFor('#transkripActiveState', 10)
                ->type('#portfolio_url', 'https://github.com/ilhamramadhan11')
                ->press('#btnSaveProfile')
                ->waitForTextIn('#alertContainer', 'berhasil diperbarui', 10)
                ->visit('/dashboard')
                ->waitFor('@checklist-profil');

            // Dua item PBI-19 di checklist dashboard berstatus lengkap
            $status = $browser->script(<<<'JS'
                return [...document.querySelectorAll('[dusk="checklist-profil"] .grid > *')]
                    .filter(el => /Transkrip Nilai|Tautan Portofolio/.test(el.textContent))
                    .map(el => el.textContent.replace(/\s+/g, ' ').trim());
            JS)[0];

            $this->assertCount(2, $status);
            foreach ($status as $baris) {
                $this->assertStringContainsString('✓ Lengkap', $baris);
            }
        });
    }
}
