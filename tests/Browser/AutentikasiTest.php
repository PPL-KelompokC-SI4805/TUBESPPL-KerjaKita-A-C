<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Laravel Dusk Browser Test untuk PBI Ilham (Modul Autentikasi):
 * - PBI-01: Registrasi akun Mahasiswa & Mitra/Penyedia
 * - PBI-02: Login, batas percobaan login, dan Logout
 * - PBI-03: Atur ulang kata sandi dengan verifikasi nama terdaftar
 *
 * Setiap test memakai email acak agar hitungan batas percobaan (rate limiter)
 * dari test lain tidak saling memengaruhi, dan diawali logout() karena Dusk
 * memakai sesi browser yang sama untuk semua test dalam satu kelas.
 */
class AutentikasiTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function emailAcak(string $prefix = 'dusk'): string
    {
        return $prefix . '.' . Str::lower(Str::random(8)) . '@kerjakita.test';
    }

    private function buatMahasiswa(string $password = 'password123'): User
    {
        $user = User::factory()->create([
            'name'     => 'Ilham Ramadhan',
            'email'    => $this->emailAcak('mhs'),
            'password' => Hash::make($password),
            'role'     => 'mahasiswa',
        ]);
        $user->mahasiswaProfile()->create(['nama_lengkap' => 'Ilham Ramadhan']);

        return $user;
    }

    /** true jika elemen punya class "hidden" (Tailwind). */
    private function tersembunyi(Browser $browser, string $selector): bool
    {
        return (bool) $browser->script(
            'return document.querySelector(' . json_encode($selector) . ").classList.contains('hidden');"
        )[0];
    }

    // ─────────────────────────── PBI-01: Registrasi ───────────────────────────

    public function test_pbi01_mahasiswa_dapat_mendaftar_dan_langsung_masuk_dashboard(): void
    {
        $email = $this->emailAcak('daftar');

        $this->browse(function (Browser $browser) use ($email) {
            $browser->logout()
                ->visit('/register')
                ->assertSee('Daftar Akun KerjaKita')
                ->assertRadioSelected('role', 'mahasiswa');

            $this->assertFalse($this->tersembunyi($browser, '#mahasiswaFields'));
            $this->assertTrue($this->tersembunyi($browser, '#penyediaFields'));

            $browser->type('#nama_lengkap', 'Ilham Ramadhan')
                ->type('#nim', '102022400111')
                ->type('#program_studi', 'Sistem Informasi')
                ->type('#universitas', 'Telkom University')
                ->type('#email', $email)
                ->type('#password', 'Rahasia123!')
                ->type('#password_confirmation', 'Rahasia123!')
                // Indikator kekuatan & kecocokan kata sandi muncul saat mengetik
                ->assertSeeIn('[data-strength-for="password"]', 'Sangat kuat')
                ->assertSeeIn('[data-match-for="password"]', 'Kata sandi cocok')
                ->press('Daftar Sekarang')
                ->waitForLocation('/dashboard')
                ->assertSee('Registrasi akun berhasil!')
                ->assertSee('Selamat Datang di KerjaKita, Ilham Ramadhan!')
                ->assertAuthenticated();
        });

        $this->assertDatabaseHas('users', ['email' => $email, 'role' => 'mahasiswa']);
        $this->assertDatabaseHas('mahasiswa_profiles', ['nama_lengkap' => 'Ilham Ramadhan', 'nim' => '102022400111']);
    }

    public function test_pbi01_mitra_dapat_mendaftar_melalui_kartu_peran_penyedia(): void
    {
        $email = $this->emailAcak('mitra');

        $this->browse(function (Browser $browser) use ($email) {
            $browser->logout()
                ->visit('/register')
                ->click('@role-penyedia')
                ->assertRadioSelected('role', 'penyedia');

            // Kolom berganti sesuai peran yang dipilih
            $this->assertTrue($this->tersembunyi($browser, '#mahasiswaFields'));
            $this->assertFalse($this->tersembunyi($browser, '#penyediaFields'));

            $browser->type('#nama_organisasi', 'PT Maju Bersama')
                ->type('#bidang_usaha', 'Teknologi Informasi')
                ->type('#email', $email)
                ->type('#password', 'Rahasia123!')
                ->type('#password_confirmation', 'Rahasia123!')
                ->press('Daftar Sekarang')
                ->waitForLocation('/dashboard')
                ->assertSee('Selamat Datang di KerjaKita, PT Maju Bersama!')
                ->assertAuthenticated();
        });

        $this->assertDatabaseHas('users', ['email' => $email, 'role' => 'penyedia']);
        $this->assertDatabaseHas('penyedia_profiles', ['nama_organisasi' => 'PT Maju Bersama']);
    }

    public function test_pbi01_registrasi_gagal_menampilkan_pesan_di_bawah_kolom(): void
    {
        $terdaftar = $this->buatMahasiswa();

        $this->browse(function (Browser $browser) use ($terdaftar) {
            $browser->logout()
                ->visit('/register')
                ->type('#email', $terdaftar->email)
                ->type('#password', '123')
                ->type('#password_confirmation', '123')
                ->assertSeeIn('[data-strength-for="password"]', 'Terlalu pendek')
                ->press('Daftar Sekarang')
                ->waitForText('Email ini sudah terdaftar')
                ->assertPathIs('/register')
                ->assertSee('Nama lengkap wajib diisi untuk akun mahasiswa.')
                ->assertSee('Kata sandi minimal 8 karakter.')
                // Email yang sudah diketik tetap dipertahankan
                ->assertInputValue('#email', $terdaftar->email)
                ->assertGuest();
        });
    }

    public function test_pbi01_tombol_mata_menampilkan_dan_menyembunyikan_kata_sandi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/register')
                ->type('#password', 'Rahasia123!')
                ->assertAttribute('#password', 'type', 'password')
                ->click('[data-toggle-password="password"]')
                ->assertAttribute('#password', 'type', 'text')
                ->assertAttribute('[data-toggle-password="password"]', 'aria-label', 'Sembunyikan kata sandi')
                ->click('[data-toggle-password="password"]')
                ->assertAttribute('#password', 'type', 'password');
        });
    }

    // ───────────────────────── PBI-02: Login & Logout ─────────────────────────

    public function test_pbi02_login_berhasil_lalu_logout_kembali_ke_halaman_masuk(): void
    {
        $user = $this->buatMahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->logout()
                ->visit('/login')
                ->assertSee('Masuk ke KerjaKita')
                ->type('#email', $user->email)
                ->type('#password', 'password123')
                ->press('Masuk')
                ->waitForLocation('/dashboard')
                ->assertSee('Selamat datang kembali di KerjaKita!')
                ->assertAuthenticatedAs($user)
                ->press('Logout')
                ->waitForLocation('/login')
                ->assertGuest()
                // Setelah logout, dashboard tidak bisa dibuka lagi
                ->visit('/dashboard')
                ->assertPathIs('/login');
        });
    }

    public function test_pbi02_login_gagal_menampilkan_pesan_dan_mempertahankan_email(): void
    {
        $user = $this->buatMahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->logout()
                ->visit('/login')
                ->type('#email', $user->email)
                ->type('#password', 'kata-sandi-salah')
                ->press('Masuk')
                ->waitFor('@login-error')
                ->assertSeeIn('@login-error', 'Email atau kata sandi yang Anda masukkan salah.')
                ->assertPathIs('/login')
                ->assertInputValue('#email', $user->email)
                ->assertGuest();
        });
    }

    public function test_pbi02_login_diblokir_sementara_setelah_5_kali_gagal(): void
    {
        $user = $this->buatMahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->logout();

            for ($i = 0; $i < 5; $i++) {
                $browser->visit('/login')
                    ->type('#email', $user->email)
                    ->type('#password', 'kata-sandi-salah')
                    ->press('Masuk')
                    ->waitFor('@login-error');
            }

            // Percobaan ke-6 dengan kata sandi BENAR tetap ditolak sementara
            $browser->visit('/login')
                ->type('#email', $user->email)
                ->type('#password', 'password123')
                ->press('Masuk')
                ->waitFor('@login-error')
                ->assertSeeIn('@login-error', 'Terlalu banyak percobaan masuk')
                ->assertPathIs('/login')
                ->assertGuest();
        });
    }

    public function test_pbi02_tautan_lupa_kata_sandi_dan_daftar_dari_halaman_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/login')
                ->clickLink('Lupa kata sandi?')
                ->waitForLocation('/forgot-password')
                ->assertSee('Atur Ulang Kata Sandi')
                ->clickLink('Kembali ke Login')
                ->waitForLocation('/login')
                ->clickLink('Daftar di sini')
                ->waitForLocation('/register')
                ->assertSee('Daftar Akun KerjaKita');
        });
    }

    // ──────────────────────── PBI-03: Atur Ulang Kata Sandi ───────────────────────

    public function test_pbi03_atur_ulang_kata_sandi_lalu_masuk_dengan_kata_sandi_baru(): void
    {
        $user = $this->buatMahasiswa('kata-sandi-lama');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->logout()
                ->visit('/forgot-password')
                ->type('#email', $user->email)
                // Tidak peka huruf besar-kecil
                ->type('#nama_terdaftar', 'ilham ramadhan')
                ->type('#new_password', 'KataSandiBaru123!')
                ->type('#new_password_confirmation', 'KataSandiBaru123!')
                ->assertSeeIn('[data-match-for="new_password"]', 'Kata sandi cocok')
                ->press('Simpan Kata Sandi Baru')
                ->waitForLocation('/login')
                ->assertSee('Kata sandi berhasil diperbarui!')
                ->type('#email', $user->email)
                ->type('#password', 'KataSandiBaru123!')
                ->press('Masuk')
                ->waitForLocation('/dashboard')
                ->assertAuthenticatedAs($user);
        });

        $this->assertTrue(Hash::check('KataSandiBaru123!', $user->fresh()->password));
    }

    public function test_pbi03_atur_ulang_ditolak_jika_nama_terdaftar_tidak_cocok(): void
    {
        $user = $this->buatMahasiswa('kata-sandi-lama');

        $this->browse(function (Browser $browser) use ($user) {
            $browser->logout()
                ->visit('/forgot-password')
                ->type('#email', $user->email)
                ->type('#nama_terdaftar', 'Orang Lain')
                ->type('#new_password', 'KataSandiBaru123!')
                ->type('#new_password_confirmation', 'KataSandiBaru123!')
                ->press('Simpan Kata Sandi Baru')
                ->waitFor('@reset-error')
                ->assertSeeIn('@reset-error', 'Email atau nama terdaftar tidak cocok')
                ->assertPathIs('/forgot-password')
                // Data yang sudah diisi tetap dipertahankan
                ->assertInputValue('#email', $user->email)
                ->assertInputValue('#nama_terdaftar', 'Orang Lain');
        });

        // Kata sandi lama tidak berubah
        $this->assertTrue(Hash::check('kata-sandi-lama', $user->fresh()->password));
    }

    public function test_pbi03_pesan_sama_untuk_email_yang_tidak_terdaftar(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/forgot-password')
                ->type('#email', $this->emailAcak('tidakada'))
                ->type('#nama_terdaftar', 'Siapa Saja')
                ->type('#new_password', 'KataSandiBaru123!')
                ->type('#new_password_confirmation', 'KataSandiBaru123!')
                ->press('Simpan Kata Sandi Baru')
                ->waitFor('@reset-error')
                // Tidak membocorkan apakah email terdaftar atau tidak
                ->assertSeeIn('@reset-error', 'Email atau nama terdaftar tidak cocok');
        });
    }
}
