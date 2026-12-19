<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengujian alur autentikasi web (PBI-01 Registrasi, PBI-02 Login, PBI-03 Lupa Password).
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role = 'mahasiswa', string $email = 'user@x.com', string $password = 'password123'): User
    {
        return User::create([
            'name'     => 'Pengguna Uji',
            'email'    => $email,
            'password' => Hash::make($password),
            'role'     => $role,
        ]);
    }

    private function dataRegistrasiMahasiswa(array $override = []): array
    {
        return array_merge([
            'email'                 => 'mhs@x.com',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role'                  => 'mahasiswa',
            'nama_lengkap'          => 'Daniel Christoper',
            'nim'                   => '102022400001',
            'universitas'           => 'Telkom University',
            'program_studi'         => 'Sistem Informasi',
        ], $override);
    }

    private function dataRegistrasiPenyedia(array $override = []): array
    {
        return array_merge([
            'email'                 => 'mitra@x.com',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role'                  => 'penyedia',
            'nama_organisasi'       => 'PT Maju Bersama',
            'bidang_usaha'          => 'Perangkat Lunak',
        ], $override);
    }

    // ───────── Halaman (GET) ─────────

    public function test_halaman_login_dapat_dibuka(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_halaman_register_dapat_dibuka(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_halaman_lupa_password_dapat_dibuka(): void
    {
        $this->get('/forgot-password')->assertOk();
    }

    public function test_pengguna_yang_sudah_login_dialihkan_dari_halaman_login(): void
    {
        $this->actingAs($this->buatUser())
            ->get('/login')
            ->assertRedirect();
    }

    public function test_tamu_dialihkan_ke_login_saat_membuka_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    // ───────── PBI-01: Registrasi ─────────

    public function test_registrasi_mahasiswa_membuat_user_dan_profil(): void
    {
        $this->post('/register', $this->dataRegistrasiMahasiswa())
            ->assertRedirect('/dashboard');

        $user = User::where('email', 'mhs@x.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame('Daniel Christoper', $user->name);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('mahasiswa_profiles', [
            'user_id'       => $user->id,
            'nama_lengkap'  => 'Daniel Christoper',
            'nim'           => '102022400001',
            'universitas'   => 'Telkom University',
            'program_studi' => 'Sistem Informasi',
            'semester'      => 1,
        ]);
        $this->assertDatabaseCount('penyedia_profiles', 0);
    }

    public function test_registrasi_penyedia_membuat_user_dan_profil_organisasi(): void
    {
        $this->post('/register', $this->dataRegistrasiPenyedia())
            ->assertRedirect('/dashboard');

        $user = User::where('email', 'mitra@x.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('penyedia', $user->role);
        $this->assertSame('PT Maju Bersama', $user->name);
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('penyedia_profiles', [
            'user_id'         => $user->id,
            'nama_organisasi' => 'PT Maju Bersama',
            'bidang_usaha'    => 'Perangkat Lunak',
        ]);
        $this->assertDatabaseCount('mahasiswa_profiles', 0);
    }

    public function test_registrasi_gagal_jika_email_sudah_terdaftar(): void
    {
        $this->buatUser('mahasiswa', 'mhs@x.com');

        $this->post('/register', $this->dataRegistrasiMahasiswa())
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_registrasi_gagal_jika_konfirmasi_password_tidak_sama(): void
    {
        $this->post('/register', $this->dataRegistrasiMahasiswa([
            'password_confirmation' => 'berbeda123',
        ]))->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registrasi_gagal_jika_password_kurang_dari_8_karakter(): void
    {
        $this->post('/register', $this->dataRegistrasiMahasiswa([
            'password'              => 'pendek',
            'password_confirmation' => 'pendek',
        ]))->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registrasi_gagal_jika_role_tidak_valid(): void
    {
        $this->post('/register', $this->dataRegistrasiMahasiswa(['role' => 'admin']))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registrasi_mahasiswa_wajib_mengisi_nama_lengkap(): void
    {
        $this->post('/register', $this->dataRegistrasiMahasiswa(['nama_lengkap' => '']))
            ->assertSessionHasErrors('nama_lengkap');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registrasi_penyedia_wajib_mengisi_nama_organisasi(): void
    {
        $this->post('/register', $this->dataRegistrasiPenyedia(['nama_organisasi' => '']))
            ->assertSessionHasErrors('nama_organisasi');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registrasi_gagal_jika_format_email_salah(): void
    {
        $this->post('/register', $this->dataRegistrasiMahasiswa(['email' => 'bukan-email']))
            ->assertSessionHasErrors('email');
    }

    // ───────── PBI-02: Login ─────────

    public function test_login_berhasil_dengan_kredensial_benar(): void
    {
        $user = $this->buatUser('mahasiswa', 'mhs@x.com', 'password123');

        $this->post('/login', ['email' => 'mhs@x.com', 'password' => 'password123'])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('success');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_penyedia_berhasil(): void
    {
        $user = $this->buatUser('penyedia', 'mitra@x.com', 'password123');

        $this->post('/login', ['email' => 'mitra@x.com', 'password' => 'password123'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $this->buatUser('mahasiswa', 'mhs@x.com', 'password123');

        $this->from('/login')
            ->post('/login', ['email' => 'mhs@x.com', 'password' => 'salah-total'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_gagal_untuk_email_yang_tidak_terdaftar(): void
    {
        $this->post('/login', ['email' => 'tidakada@x.com', 'password' => 'password123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_wajib_mengisi_email_dan_password(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_diblokir_setelah_5_kali_gagal(): void
    {
        $this->buatUser('mahasiswa', 'mhs@x.com', 'password123');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'mhs@x.com', 'password' => 'salah-total']);
        }

        // Percobaan ke-6 dengan kata sandi BENAR tetap ditolak sementara
        $this->post('/login', ['email' => 'mhs@x.com', 'password' => 'password123'])
            ->assertSessionHasErrors('email');

        $this->assertStringStartsWith('Terlalu banyak percobaan masuk.', session('errors')->first('email'));

        $this->assertGuest();
    }

    public function test_login_berhasil_mereset_hitungan_percobaan_gagal(): void
    {
        $this->buatUser('mahasiswa', 'mhs@x.com', 'password123');

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => 'mhs@x.com', 'password' => 'salah-total']);
        }
        $this->post('/login', ['email' => 'mhs@x.com', 'password' => 'password123'])->assertRedirect('/dashboard');
        $this->post('/logout');

        // Setelah berhasil login, hitungan kembali ke 0: 4 kali gagal lagi belum diblokir
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => 'mhs@x.com', 'password' => 'salah-total']);
        }
        $this->post('/login', ['email' => 'mhs@x.com', 'password' => 'password123'])->assertRedirect('/dashboard');
    }

    // ───────── PBI-03: Lupa / Ganti Password ─────────

    public function test_reset_password_memperbarui_kata_sandi(): void
    {
        $user = $this->buatUser('mahasiswa', 'mhs@x.com', 'password-lama');

        $this->post('/forgot-password', [
            'email'                     => 'mhs@x.com',
            'nama_terdaftar'            => 'Pengguna Uji',
            'new_password'              => 'password-baru',
            'new_password_confirmation' => 'password-baru',
        ])->assertRedirect(route('login'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_reset_password_lalu_bisa_login_dengan_password_baru(): void
    {
        $this->buatUser('mahasiswa', 'mhs@x.com', 'password-lama');

        $this->post('/forgot-password', [
            'email'                     => 'mhs@x.com',
            'nama_terdaftar'            => 'Pengguna Uji',
            'new_password'              => 'password-baru',
            'new_password_confirmation' => 'password-baru',
        ]);

        $this->post('/login', ['email' => 'mhs@x.com', 'password' => 'password-baru'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_reset_password_gagal_untuk_email_tidak_terdaftar(): void
    {
        $this->post('/forgot-password', [
            'email'                     => 'tidakada@x.com',
            'nama_terdaftar'            => 'Pengguna Uji',
            'new_password'              => 'password-baru',
            'new_password_confirmation' => 'password-baru',
        ])->assertSessionHasErrors('email');
    }

    public function test_reset_password_gagal_jika_konfirmasi_tidak_sama(): void
    {
        $user = $this->buatUser('mahasiswa', 'mhs@x.com', 'password-lama');

        $this->post('/forgot-password', [
            'email'                     => 'mhs@x.com',
            'nama_terdaftar'            => 'Pengguna Uji',
            'new_password'              => 'password-baru',
            'new_password_confirmation' => 'beda-sendiri',
        ])->assertSessionHasErrors('new_password');

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    public function test_reset_password_gagal_jika_nama_terdaftar_tidak_cocok(): void
    {
        $user = $this->buatUser('mahasiswa', 'mhs@x.com', 'password-lama');

        $this->from('/forgot-password')->post('/forgot-password', [
            'email'                     => 'mhs@x.com',
            'nama_terdaftar'            => 'Orang Lain',
            'new_password'              => 'password-baru',
            'new_password_confirmation' => 'password-baru',
        ])->assertRedirect('/forgot-password')->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    public function test_reset_password_wajib_mengisi_nama_terdaftar(): void
    {
        $this->buatUser('mahasiswa', 'mhs@x.com', 'password-lama');

        $this->post('/forgot-password', [
            'email'                     => 'mhs@x.com',
            'new_password'              => 'password-baru',
            'new_password_confirmation' => 'password-baru',
        ])->assertSessionHasErrors('nama_terdaftar');
    }

    public function test_reset_password_nama_tidak_peka_huruf_besar_kecil_dan_spasi(): void
    {
        $user = $this->buatUser('mahasiswa', 'mhs@x.com', 'password-lama');

        $this->post('/forgot-password', [
            'email'                     => 'mhs@x.com',
            'nama_terdaftar'            => '  pengguna   UJI ',
            'new_password'              => 'password-baru',
            'new_password_confirmation' => 'password-baru',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_reset_password_dapat_memakai_nama_organisasi_di_profil_penyedia(): void
    {
        $this->post('/register', $this->dataRegistrasiPenyedia());
        $this->post('/logout');

        $this->post('/forgot-password', [
            'email'                     => 'mitra@x.com',
            'nama_terdaftar'            => 'PT Maju Bersama',
            'new_password'              => 'password-baru',
            'new_password_confirmation' => 'password-baru',
        ])->assertRedirect(route('login'))->assertSessionHas('success');
    }

    public function test_reset_password_diblokir_setelah_5_kali_gagal(): void
    {
        $user = $this->buatUser('mahasiswa', 'mhs@x.com', 'password-lama');
        $dataSalah = [
            'email'                     => 'mhs@x.com',
            'nama_terdaftar'            => 'Orang Lain',
            'new_password'              => 'password-baru',
            'new_password_confirmation' => 'password-baru',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', $dataSalah);
        }

        // Percobaan ke-6 dengan nama yang BENAR tetap ditolak sementara
        $this->post('/forgot-password', array_merge($dataSalah, ['nama_terdaftar' => 'Pengguna Uji']))
            ->assertSessionHasErrors('email');

        $this->assertStringStartsWith('Terlalu banyak percobaan atur ulang kata sandi.', session('errors')->first('email'));

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
    }

    // ───────── Logout ─────────

    public function test_logout_mengakhiri_sesi(): void
    {
        $this->actingAs($this->buatUser())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_tamu_tidak_bisa_logout(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }
}
