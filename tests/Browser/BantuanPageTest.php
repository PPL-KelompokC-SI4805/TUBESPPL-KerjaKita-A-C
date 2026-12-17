<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * SCRUM-21 (PBI-21 / F-21): Halaman Bantuan & Panduan Registrasi / Kemitraan.
 *
 * Catatan: visibilitas elemen dicek lewat class "hidden" (Tailwind) dengan
 * JavaScript, supaya test tetap stabil walaupun CDN Tailwind lambat dimuat.
 */
class BantuanPageTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** true jika elemen yang cocok dengan $selector punya class "hidden". */
    private function isHidden(Browser $browser, string $selector): bool
    {
        $result = $browser->script(
            'return document.querySelector(' . json_encode($selector) . ").classList.contains('hidden');"
        );

        return (bool) $result[0];
    }

    /** Jumlah kartu FAQ yang sedang tampil (tidak ber-class "hidden"). */
    private function jumlahFaqTampil(Browser $browser): int
    {
        return (int) $browser->script("return document.querySelectorAll('.faq-item:not(.hidden)').length;")[0];
    }

    public function test_tamu_dapat_membuka_halaman_bantuan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/bantuan')
                ->assertRouteIs('bantuan')
                ->assertSee('Pusat Bantuan & Panduan Registrasi / Kemitraan')
                ->assertSee('Alur & Panduan Penggunaan Platform')
                ->assertSee('Pertanyaan yang Sering Diajukan (FAQ)')
                ->assertSee('Masuk')
                ->assertSee('Daftar Akun')
                ->assertSee('Daftar Sekarang')
                ->assertDontSee('Kembali ke Dashboard');

            $this->assertSame(5, $this->jumlahFaqTampil($browser), 'Semua FAQ (5) tampil saat pertama dibuka');
        });
    }

    public function test_tab_panduan_dapat_berpindah_antara_penyedia_dan_mahasiswa(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/bantuan');

            // Default: panduan penyedia tampil, panduan mahasiswa tersembunyi
            $this->assertFalse($this->isHidden($browser, '#guide-penyedia'));
            $this->assertTrue($this->isHidden($browser, '#guide-mahasiswa'));
            $browser->assertSeeIn('#guide-penyedia', 'Registrasi Akun Mitra');

            // Klik tab Mahasiswa
            $browser->click('#tab-mahasiswa');
            $this->assertTrue($this->isHidden($browser, '#guide-penyedia'));
            $this->assertFalse($this->isHidden($browser, '#guide-mahasiswa'));
            $browser->assertSeeIn('#guide-mahasiswa', 'Daftar Akun Mahasiswa')
                ->assertSeeIn('#guide-mahasiswa', 'Ajukan & Pantau Lamaran');

            // Kembali ke tab Penyedia
            $browser->click('#tab-penyedia');
            $this->assertFalse($this->isHidden($browser, '#guide-penyedia'));
            $this->assertTrue($this->isHidden($browser, '#guide-mahasiswa'));
        });
    }

    public function test_faq_dapat_dibuka_dan_ditutup(): void
    {
        $this->browse(function (Browser $browser) {
            $faqPertama = '.faq-item:first-child';

            $browser->visit('/bantuan');
            $this->assertTrue($this->isHidden($browser, "$faqPertama .faq-answer"), 'Jawaban FAQ awalnya tertutup');
            $browser->assertSeeIn("$faqPertama .faq-icon", '+');

            // Buka
            $browser->click("$faqPertama button");
            $this->assertFalse($this->isHidden($browser, "$faqPertama .faq-answer"));
            $browser->assertSeeIn("$faqPertama .faq-answer", 'Penyedia Lowongan')
                ->assertSeeIn("$faqPertama .faq-icon", '−');

            // Tutup lagi
            $browser->click("$faqPertama button");
            $this->assertTrue($this->isHidden($browser, "$faqPertama .faq-answer"));
            $browser->assertSeeIn("$faqPertama .faq-icon", '+');
        });
    }

    public function test_pencarian_faq_menyaring_topik_dan_menampilkan_pesan_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/bantuan')
                ->type('#faq-search', 'transkrip');

            $this->assertSame(1, $this->jumlahFaqTampil($browser), 'Hanya FAQ berkas CV & transkrip yang tampil');
            $this->assertTrue($this->isHidden($browser, '#faq-empty'));

            // Kata kunci yang tidak ada di FAQ mana pun
            $browser->type('#faq-search', 'xyzabc tidak ada');
            $this->assertSame(0, $this->jumlahFaqTampil($browser));
            $this->assertFalse($this->isHidden($browser, '#faq-empty'));
            $browser->assertSeeIn('#faq-empty', 'Topik bantuan tidak ditemukan');

            // Kosongkan pencarian: semua FAQ kembali tampil
            $browser->clear('#faq-search')->keys('#faq-search', ' ', '{backspace}');
            $this->assertSame(5, $this->jumlahFaqTampil($browser));
            $this->assertTrue($this->isHidden($browser, '#faq-empty'));
        });
    }

    public function test_filter_kategori_faq(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/bantuan');

            $browser->press('Kemitraan & Penyedia');
            $this->assertSame(2, $this->jumlahFaqTampil($browser));
            $this->assertFalse($this->isHidden($browser, '.faq-item[data-category="kemitraan"]'));
            $this->assertTrue($this->isHidden($browser, '.faq-item[data-category="lamaran"]'));

            $browser->press('Registrasi & Akun');
            $this->assertSame(1, $this->jumlahFaqTampil($browser));

            $browser->press('Berkas & Lamaran');
            $this->assertSame(2, $this->jumlahFaqTampil($browser));

            $browser->press('Semua');
            $this->assertSame(5, $this->jumlahFaqTampil($browser));
        });
    }

    public function test_mahasiswa_login_melihat_navigasi_dan_dapat_kembali_ke_dashboard(): void
    {
        $mahasiswa = User::factory()->create(['role' => 'mahasiswa']);

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            $browser->loginAs($mahasiswa)
                ->visit('/bantuan')
                ->assertSee('Kembali ke Dashboard')
                ->assertSee('Ke Dashboard Utama')
                ->assertDontSee('Daftar Sekarang')
                ->assertPresent('a[href$="/mahasiswa/lowongan"]')
                ->clickLink('Kembali ke Dashboard')
                ->waitForRoute('dashboard')
                ->assertRouteIs('dashboard');
        });
    }

    public function test_penyedia_login_melihat_menu_bantuan_kemitraan(): void
    {
        $penyedia = User::factory()->create(['role' => 'penyedia']);

        $this->browse(function (Browser $browser) use ($penyedia) {
            $browser->loginAs($penyedia)
                ->visit('/bantuan')
                ->assertSee('Kembali ke Dashboard')
                ->assertPresent('a[href$="/penyedia/lowongan"]')
                ->assertMissing('a[href$="/mahasiswa/lowongan"]');
        });
    }
}
