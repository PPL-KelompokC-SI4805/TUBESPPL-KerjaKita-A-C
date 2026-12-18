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
 * Penyempurnaan UI/UX Navbar & Identitas Visual Website KerjaKita.
 *
 * Memastikan logo/ikon resmi KerjaKita tampil dan termuat dengan baik serta
 * elemen navigasi navbar konsisten di halaman autentikasi, mahasiswa, dan penyedia.
 */
class NavbarIdentitasVisualTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Memastikan elemen gambar dengan selector $selector sudah termuat sempurna di browser. */
    private function assertGambarTermuat(Browser $browser, string $selector, string $pesan = ''): void
    {
        $browser->waitUntil(
            '(() => { const img = document.querySelector(' . json_encode($selector) . '); return !!(img && img.complete && img.naturalWidth > 0); })()',
            10
        );

        $naturalWidth = (int) $browser->script(
            'const img = document.querySelector(' . json_encode($selector) . '); return img ? img.naturalWidth : 0;'
        )[0];

        $this->assertGreaterThan(0, $naturalWidth, $pesan ?: "Gambar {$selector} harus termuat (naturalWidth > 0)");
    }

    public function test_halaman_login_menampilkan_ikon_logo_kerjakita(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/login')
                ->assertRouteIs('login')
                ->assertPresent('img[src*="images/kerjakita-icon.png"][alt="Logo KerjaKita"]')
                ->assertSee('Masuk ke KerjaKita')
                ->assertSee('Portal Karir & Magang Mahasiswa');

            $this->assertGambarTermuat(
                $browser,
                'img[src*="images/kerjakita-icon.png"]',
                'Ikon logo KerjaKita di halaman login harus termuat'
            );
        });
    }

    public function test_navbar_dashboard_mahasiswa_menampilkan_logo_dan_menu_lengkap(): void
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Natasya Mahasiswa',
        ]);
        MahasiswaProfileFactory::new()->create([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Natasya Mahasiswa',
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                ->visit('/dashboard')
                ->assertRouteIs('dashboard')
                ->assertPresent('nav a[href$="/dashboard"] img[src*="images/kerjakita-logo.png"]')
                ->assertSeeIn('nav', 'Dashboard')
                ->assertSeeIn('nav', 'Cari Lowongan')
                ->assertSeeIn('nav', 'Lowongan Tersimpan')
                ->assertSeeIn('nav', 'Riwayat Lamaran')
                ->assertSeeIn('nav', 'Profil Mahasiswa')
                ->assertSeeIn('nav', 'Natasya Mahasiswa')
                ->assertSeeIn('nav', 'Logout');

            $this->assertGambarTermuat(
                $browser,
                'nav img[src*="images/kerjakita-logo.png"]',
                'Logo utama KerjaKita di navbar dashboard harus termuat'
            );
        });
    }

    public function test_navbar_dan_ikon_logo_konsisten_di_semua_halaman_mahasiswa(): void
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Natasya Mahasiswa',
        ]);
        MahasiswaProfileFactory::new()->create([
            'user_id'      => $user->id,
            'nama_lengkap' => 'Natasya Mahasiswa',
        ]);

        $halamanMahasiswa = [
            '/mahasiswa/lowongan',
            '/mahasiswa/lowongan-tersimpan',
            '/mahasiswa/lamaran',
            '/mahasiswa/profil',
        ];

        $this->browse(function (Browser $browser) use ($user, $halamanMahasiswa) {
            $browser->loginAs($user);

            foreach ($halamanMahasiswa as $url) {
                $browser->visit($url)
                    ->assertPresent('a[href$="/dashboard"] img[src*="images/kerjakita-icon.png"]')
                    ->assertSee('Cari Lowongan')
                    ->assertSee('Lowongan Tersimpan')
                    ->assertSee('Riwayat Lamaran')
                    ->assertSee('Profil Mahasiswa')
                    ->assertSee('Logout');

                $this->assertGambarTermuat(
                    $browser,
                    'a[href$="/dashboard"] img[src*="images/kerjakita-icon.png"]',
                    "Ikon KerjaKita di navbar {$url} harus termuat"
                );
            }

            // Klik logo dari halaman profil mahasiswa kembali ke dashboard
            $browser->click('a[href$="/dashboard"]')
                ->waitForRoute('dashboard')
                ->assertRouteIs('dashboard');
        });
    }

    public function test_navbar_dan_identitas_visual_konsisten_di_halaman_penyedia(): void
    {
        $user = User::factory()->create([
            'role' => 'penyedia',
            'name' => 'PT Mitra KerjaKita',
        ]);
        $profil = PenyediaProfileFactory::new()->create([
            'user_id'         => $user->id,
            'nama_organisasi' => 'PT Mitra KerjaKita',
        ]);
        $kategori = KategoriLowongan::factory()->bernama('Teknologi')->create();
        $lowongan = Lowongan::factory()->create([
            'penyedia_id'  => $profil->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'UI/UX Intern',
        ]);

        $this->browse(function (Browser $browser) use ($user, $lowongan) {
            // 1. Dashboard penyedia: logo penuh + kartu menuju Profil Organisasi
            $browser->loginAs($user)
                ->visit('/dashboard')
                ->assertPresent('nav img[src*="images/kerjakita-logo.png"]')
                ->assertSeeIn('nav', 'PT Mitra KerjaKita')
                ->assertSee('Kelola Profil Organisasi');

            $this->assertGambarTermuat($browser, 'nav img[src*="images/kerjakita-logo.png"]');

            // Navigasi ke halaman Profil Penyedia dari dashboard
            $browser->clickLink('Kelola Profil Organisasi →')
                ->waitForRoute('penyedia.profil')
                ->assertRouteIs('penyedia.profil')
                ->assertPresent('nav a[href$="/dashboard"] img[src*="images/kerjakita-icon.png"]')
                ->assertSeeIn('nav', 'Kembali ke Dashboard')
                ->assertSeeIn('nav', 'Logout');

            $this->assertGambarTermuat($browser, 'nav img[src*="images/kerjakita-icon.png"]');

            // 2. Halaman Daftar Lowongan Penyedia
            $browser->visit('/penyedia/lowongan')
                ->assertPresent('nav a[href$="/dashboard"] img[src*="images/kerjakita-icon.png"]')
                ->assertSeeIn('nav', 'Kembali ke Dashboard')
                ->assertSeeIn('nav', 'PT Mitra KerjaKita')
                ->assertSeeIn('nav', 'Logout');

            $this->assertGambarTermuat($browser, 'nav img[src*="images/kerjakita-icon.png"]');

            // 3. Halaman Daftar Pelamar Penyedia
            $browser->visit('/penyedia/lowongan/' . $lowongan->id . '/pelamar')
                ->assertPresent('nav a[href$="/dashboard"] img[src*="images/kerjakita-icon.png"]')
                ->assertSeeIn('nav', 'Beranda')
                ->assertSeeIn('nav', 'Kelola Lowongan')
                ->assertSeeIn('nav', 'Logout');

            $this->assertGambarTermuat($browser, 'nav img[src*="images/kerjakita-icon.png"]');

            // Klik link Beranda di navbar kembali ke dashboard
            $browser->clickLink('Beranda')
                ->waitForRoute('dashboard')
                ->assertRouteIs('dashboard');
        });
    }
}
