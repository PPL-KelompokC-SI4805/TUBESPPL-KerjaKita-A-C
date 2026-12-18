<?php

namespace Tests\Browser;

use App\Models\PenyediaProfile;
use App\Models\User;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Modul M3 (F-07, F-08, F-09): Profil Organisasi Penyedia & Kelola Logo.
 *
 * Catatan: visibilitas elemen dicek lewat class "hidden" (Tailwind) dengan
 * JavaScript, supaya test tetap stabil walaupun CDN Tailwind lambat dimuat.
 */
class PenyediaProfilTest extends DuskTestCase
{
    use DatabaseMigrations;

    /** Daftar file sementara lokal yang dibuat selama test untuk dibersihkan di tearDown. */
    private array $tempFiles = [];

    /** Daftar path logo pada disk public yang perlu dibersihkan di tearDown. */
    private array $uploadedPaths = [];

    /** PNG 1x1 piksel valid (base64) agar tidak bergantung pada ekstensi GD. */
    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        foreach ($this->uploadedPaths as $storagePath) {
            if ($storagePath && Storage::disk('public')->exists($storagePath)) {
                Storage::disk('public')->delete($storagePath);
            }
        }

        $this->tempFiles = [];
        $this->uploadedPaths = [];

        parent::tearDown();
    }

    /** true jika elemen yang cocok dengan $selector punya class "hidden". */
    private function isHidden(Browser $browser, string $selector): bool
    {
        $result = $browser->script(
            'return document.querySelector(' . json_encode($selector) . ").classList.contains('hidden');"
        );

        return (bool) $result[0];
    }

    /** Tunggu hingga data profil selesai dimuat oleh Axios dan #profileContent tampil. */
    private function tungguProfilDimuat(Browser $browser): void
    {
        $browser->waitUntil(
            "!document.getElementById('profileContent').classList.contains('hidden')",
            15
        );
    }

    /** Membuat file PNG sementara yang valid untuk uji unggah logo. */
    private function buatFilePngSementara(string $prefix = 'dusk_logo_'): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix . uniqid() . '.png';
        file_put_contents($path, base64_decode(self::TINY_PNG_BASE64));
        $this->tempFiles[] = $path;

        return $path;
    }

    /** Membuat file teks sementara untuk uji penolakan format non-gambar. */
    private function buatFileTeksSementara(): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dusk_invalid_' . uniqid() . '.txt';
        file_put_contents($path, 'bukan gambar');
        $this->tempFiles[] = $path;

        return $path;
    }

    public function test_tamu_dialihkan_ke_login_saat_membuka_profil_penyedia(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/penyedia/profil')
                ->assertRouteIs('login');
        });
    }

    public function test_mahasiswa_tidak_dapat_mengakses_halaman_profil_penyedia(): void
    {
        $mahasiswa = MahasiswaProfileFactory::new()->create();

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            $browser->loginAs($mahasiswa->user)
                ->visit('/penyedia/profil')
                ->assertRouteIs('dashboard')
                ->assertSee('Halaman ini khusus untuk peran penyedia.');
        });
    }

    public function test_penyedia_dapat_melihat_profil_organisasi_dan_email_readonly(): void
    {
        $user = User::factory()->create([
            'role'  => 'penyedia',
            'name'  => 'PT Teknologi Nusantara',
            'email' => 'hr@teknologinusantara.test',
        ]);

        $profil = PenyediaProfileFactory::new()->create([
            'user_id'         => $user->id,
            'nama_organisasi' => 'PT Teknologi Nusantara',
            'bidang_usaha'    => 'Teknologi Informasi',
            'kontak'          => '081234567890',
            'website'         => 'https://teknologinusantara.test',
            'kota'            => 'Bandung',
            'alamat'          => 'Jl. Telekomunikasi No. 1, Bojongsoang',
            'deskripsi'       => 'Perusahaan pengembang perangkat lunak kampus.',
            'logo_path'       => null,
        ]);

        $this->browse(function (Browser $browser) use ($user, $profil) {
            $browser->loginAs($user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            $browser->assertSee('Profil Organisasi & Kelola Logo')
                ->assertSee('Modul M3 (F-07, F-08, F-09)')
                ->assertSeeIn('#navUserName', 'PT Teknologi Nusantara')
                ->assertInputValue('#user_email', 'hr@teknologinusantara.test')
                ->assertInputValue('#nama_organisasi', $profil->nama_organisasi)
                ->assertInputValue('#bidang_usaha', $profil->bidang_usaha)
                ->assertInputValue('#kontak', $profil->kontak)
                ->assertInputValue('#website', $profil->website)
                ->assertInputValue('#kota', $profil->kota)
                ->assertInputValue('#alamat', $profil->alamat)
                ->assertInputValue('#deskripsi', $profil->deskripsi)
                ->assertSeeIn('#deskripsiCounter', strlen($profil->deskripsi) . ' / 2000 karakter');

            // Field email harus bersifat read-only
            $isReadOnly = (bool) $browser->script("return document.getElementById('user_email').readOnly;")[0];
            $this->assertTrue($isReadOnly, 'Input email harus bersifat read-only');

            // Belum ada logo: dropzone tampil, state logo aktif tersembunyi
            $this->assertFalse($this->isHidden($browser, '#logoEmptyState'));
            $this->assertTrue($this->isHidden($browser, '#logoActiveState'));
        });
    }

    public function test_penyedia_dapat_mengubah_profil_organisasi_dan_tersinkronisasi(): void
    {
        $user = User::factory()->create([
            'role' => 'penyedia',
            'name' => 'PT Lama Sejahtera',
        ]);

        $profil = PenyediaProfileFactory::new()->minimal()->create([
            'user_id'         => $user->id,
            'nama_organisasi' => 'PT Lama Sejahtera',
        ]);

        $deskripsiBaru = 'Kami membangun produk digital kolaboratif bersama mahasiswa berbakat.';

        $this->browse(function (Browser $browser) use ($user, $deskripsiBaru) {
            $browser->loginAs($user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            $browser->clear('#nama_organisasi')
                ->type('#nama_organisasi', 'PT Karya Digital Indonesia')
                ->type('#bidang_usaha', 'Software Engineering')
                ->type('#kontak', '082198765432')
                ->type('#website', 'https://karyadigital.co.id')
                ->type('#kota', 'Jakarta')
                ->type('#alamat', 'Jl. Sudirman Kav. 10, Jakarta Selatan')
                ->type('#deskripsi', $deskripsiBaru)
                ->assertSeeIn('#deskripsiCounter', strlen($deskripsiBaru) . ' / 2000 karakter')
                ->click('#btnSaveProfile')
                ->waitUntil(
                    "!document.getElementById('alertContainer').classList.contains('hidden')",
                    15
                )
                ->assertSeeIn('#alertMessage', 'Profil organisasi berhasil diperbarui!')
                ->assertSeeIn('#navUserName', 'PT Karya Digital Indonesia');

            // Muat ulang halaman untuk memastikan perubahan tersimpan permanen
            $browser->refresh();
            $this->tungguProfilDimuat($browser);

            $browser->assertInputValue('#nama_organisasi', 'PT Karya Digital Indonesia')
                ->assertInputValue('#bidang_usaha', 'Software Engineering')
                ->assertInputValue('#kontak', '082198765432')
                ->assertInputValue('#website', 'https://karyadigital.co.id')
                ->assertInputValue('#kota', 'Jakarta')
                ->assertInputValue('#alamat', 'Jl. Sudirman Kav. 10, Jakarta Selatan')
                ->assertInputValue('#deskripsi', $deskripsiBaru);
        });

        // Verifikasi database profil dan sinkronisasi nama pada tabel users
        $profil->refresh();
        $user->refresh();

        $this->assertSame('PT Karya Digital Indonesia', $profil->nama_organisasi);
        $this->assertSame('PT Karya Digital Indonesia', $user->name);
        $this->assertSame('Software Engineering', $profil->bidang_usaha);
        $this->assertSame('Jakarta', $profil->kota);
        $this->assertSame('https://karyadigital.co.id', $profil->website);
    }

    public function test_validasi_gagal_saat_format_website_tidak_valid(): void
    {
        $profil = PenyediaProfileFactory::new()->create([
            'nama_organisasi' => 'PT Validasi Website',
            'website'         => 'https://valid.test',
        ]);

        $this->browse(function (Browser $browser) use ($profil) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            // Nonaktifkan validasi HTML5 bawaan browser agar validasi 422 dari server teruji di UI
            $browser->script("document.getElementById('profileForm').noValidate = true;");

            $browser->clear('#website')
                ->type('#website', 'bukan-url-valid')
                ->click('#btnSaveProfile')
                ->waitUntil(
                    "!document.getElementById('err_website').classList.contains('hidden')",
                    15
                )
                ->assertSeeIn('#alertMessage', 'Mohon periksa kembali kolom input formulir Anda.')
                ->assertSeeIn('#err_website', 'Website harus berupa URL yang valid');
        });

        // Nilai website di database tidak berubah
        $this->assertSame('https://valid.test', $profil->fresh()->website);
    }

    public function test_penyedia_dapat_mengunggah_dan_mengganti_logo_organisasi(): void
    {
        $profil = PenyediaProfileFactory::new()->create([
            'nama_organisasi' => 'PT Logo Kreatif',
            'logo_path'       => null,
        ]);

        $logoPertama = $this->buatFilePngSementara('logo_awal_');
        $logoKedua   = $this->buatFilePngSementara('logo_baru_');

        $this->browse(function (Browser $browser) use ($profil, $logoPertama, $logoKedua) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            $this->assertFalse($this->isHidden($browser, '#logoEmptyState'));
            $this->assertTrue($this->isHidden($browser, '#logoActiveState'));

            // F-09: Unggah logo pertama
            $browser->attach('#logoFileInput', $logoPertama)
                ->waitUntil(
                    "!document.getElementById('logoActiveState').classList.contains('hidden')",
                    15
                )
                ->assertSeeIn('#alertMessage', 'Logo organisasi berhasil diunggah!');

            $this->assertTrue($this->isHidden($browser, '#logoEmptyState'));
            $this->assertFalse($this->isHidden($browser, '#logoActiveState'));

            $pathPertama = $profil->fresh()->logo_path;
            $this->assertNotNull($pathPertama);
            $this->uploadedPaths[] = $pathPertama;
            $this->assertTrue(Storage::disk('public')->exists($pathPertama));

            $previewSrc = (string) $browser->script("return document.getElementById('logoPreview').getAttribute('src') || '';")[0];
            $this->assertStringContainsString('/storage/logo/', $previewSrc);

            // Tunggu 1 detik agar timestamp nama file berbeda saat mengganti logo
            sleep(1);

            // F-09: Ganti logo dengan file kedua
            $browser->attach('#logoFileInput', $logoKedua)
                ->waitUntil(
                    "document.getElementById('alertMessage').textContent.includes('Logo organisasi berhasil diunggah!') && !document.getElementById('logoActiveState').classList.contains('hidden')",
                    15
                );

            $pathKedua = $profil->fresh()->logo_path;
            $this->assertNotNull($pathKedua);
            $this->uploadedPaths[] = $pathKedua;
            $this->assertNotSame($pathPertama, $pathKedua);
            $this->assertFalse(Storage::disk('public')->exists($pathPertama), 'Logo lama harus terhapus saat diganti');
            $this->assertTrue(Storage::disk('public')->exists($pathKedua), 'Logo baru harus tersimpan di storage');
        });
    }

    public function test_unggah_logo_format_tidak_valid_ditolak_di_halaman_profil(): void
    {
        $profil = PenyediaProfileFactory::new()->create([
            'nama_organisasi' => 'PT Format Salah',
            'logo_path'       => null,
        ]);

        $fileTeks = $this->buatFileTeksSementara();

        $this->browse(function (Browser $browser) use ($profil, $fileTeks) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            $browser->attach('#logoFileInput', $fileTeks)
                ->waitUntil(
                    "!document.getElementById('alertContainer').classList.contains('hidden')",
                    10
                )
                ->assertSeeIn('#alertMessage', 'Format file tidak valid. Logo wajib berformat JPG atau PNG.');

            $this->assertFalse($this->isHidden($browser, '#logoEmptyState'));
            $this->assertTrue($this->isHidden($browser, '#logoActiveState'));
        });

        $this->assertNull($profil->fresh()->logo_path);
    }

    public function test_penyedia_dapat_menghapus_logo_melalui_modal_konfirmasi(): void
    {
        $storagePath = 'logo/dusk_hapus_' . uniqid() . '.png';
        Storage::disk('public')->put($storagePath, base64_decode(self::TINY_PNG_BASE64));
        $this->uploadedPaths[] = $storagePath;

        $profil = PenyediaProfileFactory::new()->denganLogo($storagePath)->create([
            'nama_organisasi' => 'PT Hapus Logo',
        ]);

        $this->browse(function (Browser $browser) use ($profil) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            $this->assertFalse($this->isHidden($browser, '#logoActiveState'));
            $this->assertTrue($this->isHidden($browser, '#logoEmptyState'));

            // Buka modal konfirmasi lalu klik Batal
            $browser->press('Hapus Logo');
            $this->assertFalse($this->isHidden($browser, '#deleteLogoModal'));
            $browser->assertSeeIn('#deleteLogoModal', 'Hapus Logo Organisasi?')
                ->press('Batal');
            $this->assertTrue($this->isHidden($browser, '#deleteLogoModal'));

            // Buka modal lagi lalu konfirmasi hapus
            $browser->press('Hapus Logo');
            $this->assertFalse($this->isHidden($browser, '#deleteLogoModal'));

            $browser->click('#btnConfirmDeleteLogo')
                ->waitUntil(
                    "!document.getElementById('logoEmptyState').classList.contains('hidden')",
                    15
                )
                ->assertSeeIn('#alertMessage', 'Logo organisasi berhasil dihapus.');

            $this->assertTrue($this->isHidden($browser, '#deleteLogoModal'));
            $this->assertTrue($this->isHidden($browser, '#logoActiveState'));
            $this->assertFalse($this->isHidden($browser, '#logoEmptyState'));
        });

        $this->assertNull($profil->fresh()->logo_path);
        $this->assertFalse(Storage::disk('public')->exists($storagePath));
    }
}
