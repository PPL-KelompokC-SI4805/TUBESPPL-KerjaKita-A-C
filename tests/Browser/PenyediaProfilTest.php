<?php

namespace Tests\Browser;

use App\Models\User;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Halaman Profil Organisasi & Kelola Logo Penyedia (F-07, F-08, F-09).
 *
 * Mencakup autentikasi/RBAC, lihat & ubah profil, live preview, indikator
 * kelengkapan profil, validasi form, pratinjau logo sebelum disimpan,
 * unggah/ganti/hapus logo, serta peringatan perubahan belum disimpan.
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

    /** Membuat file PNG sementara dengan dimensi valid (default 120×120 px) untuk uji unggah logo. */
    private function buatFilePngSementara(string $prefix = 'dusk_logo_', int $width = 120, int $height = 120): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix . uniqid() . '.png';
        $img = imagecreatetruecolor($width, $height);
        $blue = imagecolorallocate($img, 37, 99, 235);
        imagefill($img, 0, 0, $blue);
        imagepng($img, $path);
        imagedestroy($img);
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
                ->assertSee('Informasi Organisasi')
                ->assertSeeIn('#navUserName', 'PT Teknologi Nusantara')
                ->assertInputValue('#user_email', 'hr@teknologinusantara.test')
                ->assertInputValue('#nama_organisasi', $profil->nama_organisasi)
                ->assertInputValue('#bidang_usaha', $profil->bidang_usaha)
                ->assertInputValue('#kontak', $profil->kontak)
                ->assertInputValue('#website', $profil->website)
                ->assertInputValue('#kota', $profil->kota)
                ->assertInputValue('#alamat', $profil->alamat)
                ->assertInputValue('#deskripsi', $profil->deskripsi)
                ->assertSeeIn('#deskripsiCounter', strlen($profil->deskripsi) . ' / 2000 karakter')
                // 7 dari 8 terisi (logo belum ada) = 88%
                ->assertSeeIn('#completenessPercent', '88%')
                ->assertSeeIn('#completenessMissingSummary', 'Belum dilengkapi: Logo Organisasi.')
                // Live preview menampilkan data tersimpan termasuk kota (bukan alamat lengkap)
                ->assertSeeIn('#previewNamaOrganisasi', 'PT Teknologi Nusantara')
                ->assertSeeIn('#previewBidangUsaha', 'Teknologi Informasi')
                ->assertSeeIn('#previewLokasi', 'Bandung')
                ->assertDontSeeIn('#previewLokasi', 'Telekomunikasi');

            // Field email harus bersifat read-only
            $isReadOnly = (bool) $browser->script("return document.getElementById('user_email').readOnly;")[0];
            $this->assertTrue($isReadOnly, 'Input email harus bersifat read-only');

            // Belum ada logo: dropzone tampil, state logo aktif & draft tersembunyi
            $this->assertFalse($this->isHidden($browser, '#logoEmptyState'));
            $this->assertTrue($this->isHidden($browser, '#logoActiveState'));
            $this->assertTrue($this->isHidden($browser, '#logoDraftState'));
        });
    }

    public function test_live_preview_kelengkapan_dan_ubah_profil_tersinkronisasi(): void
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

            // Awalnya hanya nama organisasi yang terisi (1/8 = 13%) dan lokasi belum diisi
            $browser->assertSeeIn('#completenessPercent', '13%')
                ->assertSeeIn('#previewLokasi', 'Lokasi belum diisi');

            $browser->clear('#nama_organisasi')
                ->type('#nama_organisasi', 'PT Karya Digital Indonesia')
                ->type('#bidang_usaha', 'Software Engineering')
                ->type('#kontak', '082198765432')
                ->type('#website', 'https://karyadigital.co.id')
                ->type('#kota', 'Jakarta')
                ->type('#alamat', 'Jl. Sudirman Kav. 10, Jakarta Selatan')
                ->type('#deskripsi', $deskripsiBaru)
                // Verifikasi perubahan real-time SEBELUM disimpan
                ->assertSeeIn('#deskripsiCounter', strlen($deskripsiBaru) . ' / 2000 karakter')
                ->assertSeeIn('#completenessPercent', '88%')
                ->assertSeeIn('#previewNamaOrganisasi', 'PT Karya Digital Indonesia')
                ->assertSeeIn('#previewBidangUsaha', 'Software Engineering')
                ->assertSeeIn('#previewLokasi', 'Jakarta')
                ->assertDontSeeIn('#previewLokasi', 'Sudirman')
                ->assertSeeIn('#previewDeskripsi', $deskripsiBaru);

            $this->assertFalse($this->isHidden($browser, '#unsavedBadge'));

            // PBI-08: Klik Simpan -> tampil modal konfirmasi perubahan, uji Batal lalu Ya, Simpan
            $browser->click('#btnSaveProfile');
            $this->assertFalse($this->isHidden($browser, '#saveProfileConfirmModal'));
            $browser->assertSeeIn('#saveProfileConfirmModal', 'Simpan Perubahan Profil?')
                ->assertSeeIn('#saveConfirmChangedFields', 'Nama Organisasi')
                ->click('#btnCancelSaveProfile');
            $this->assertTrue($this->isHidden($browser, '#saveProfileConfirmModal'));

            // Klik Simpan lagi lalu konfirmasi Ya, Simpan
            $browser->click('#btnSaveProfile')
                ->click('#btnConfirmSaveProfile')
                ->waitUntil(
                    "!document.getElementById('alertContainer').classList.contains('hidden')",
                    15
                )
                ->assertSeeIn('#alertMessage', 'Profil organisasi berhasil diperbarui!')
                ->assertSeeIn('#navUserName', 'PT Karya Digital Indonesia')
                ->assertSeeIn('#profileLastUpdated', 'Terakhir diperbarui:');

            // Setelah berhasil disimpan, badge perubahan belum disimpan harus hilang
            $this->assertTrue($this->isHidden($browser, '#unsavedBadge'));

            // Muat ulang halaman untuk memastikan perubahan tersimpan permanen
            $browser->refresh();
            $this->tungguProfilDimuat($browser);

            $browser->assertInputValue('#nama_organisasi', 'PT Karya Digital Indonesia')
                ->assertInputValue('#bidang_usaha', 'Software Engineering')
                ->assertInputValue('#kontak', '082198765432')
                ->assertInputValue('#website', 'https://karyadigital.co.id')
                ->assertInputValue('#kota', 'Jakarta')
                ->assertInputValue('#alamat', 'Jl. Sudirman Kav. 10, Jakarta Selatan')
                ->assertInputValue('#deskripsi', $deskripsiBaru)
                ->assertSeeIn('#previewLokasi', 'Jakarta');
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

    public function test_validasi_gagal_saat_nama_kosong_atau_format_website_tidak_valid(): void
    {
        $profil = PenyediaProfileFactory::new()->create([
            'nama_organisasi' => 'PT Validasi Website',
            'website'         => 'https://valid.test',
        ]);

        $this->browse(function (Browser $browser) use ($profil) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            // Uji validasi input wajib nama_organisasi hanya berisi spasi, kontak salah, dan website tidak valid
            $browser->clear('#nama_organisasi')
                ->type('#nama_organisasi', '     ')
                ->clear('#kontak')
                ->type('#kontak', 'abc-telepon')
                ->clear('#website')
                ->type('#website', 'bukan-url-valid')
                ->click('#btnSaveProfile')
                ->waitUntil(
                    "!document.getElementById('err_website').classList.contains('hidden')",
                    15
                )
                ->assertSeeIn('#alertMessage', 'Mohon periksa kembali kolom input formulir Anda.')
                ->assertSeeIn('#err_nama_organisasi', 'Nama organisasi wajib diisi')
                ->assertSeeIn('#err_kontak', 'Format kontak tidak valid')
                ->assertSeeIn('#err_website', 'Website harus berupa URL yang valid')
                // Input pengguna tetap dipertahankan saat validasi gagal
                ->assertInputValue('#kontak', 'abc-telepon')
                ->assertInputValue('#website', 'bukan-url-valid')
                // Tombol Batalkan Perubahan mengembalikan form ke data tersimpan
                ->click('#btnResetChanges')
                ->assertInputValue('#nama_organisasi', 'PT Validasi Website')
                ->assertInputValue('#website', 'https://valid.test');
        });

        // Nilai di database tidak berubah
        $this->assertSame('PT Validasi Website', $profil->fresh()->nama_organisasi);
        $this->assertSame('https://valid.test', $profil->fresh()->website);
    }

    public function test_penyedia_dapat_pratinjau_mengunggah_dan_mengganti_logo_organisasi(): void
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

            // F-09: Pilih file -> tampil pratinjau sebelum disimpan (draft)
            $browser->attach('#logoFileInput', $logoPertama)
                ->waitUntil(
                    "!document.getElementById('logoDraftState').classList.contains('hidden')",
                    10
                )
                ->assertSeeIn('#logoDraftState', 'Pratinjau Sebelum Disimpan');

            // Belum tersimpan di database sebelum klik Simpan Logo
            $this->assertNull($profil->fresh()->logo_path);

            // Uji batal draft kembali ke state kosong
            $browser->click('#btnCancelLogoDraft');
            $this->assertTrue($this->isHidden($browser, '#logoDraftState'));
            $this->assertFalse($this->isHidden($browser, '#logoEmptyState'));

            // Pilih ulang lalu klik Simpan Logo
            $browser->attach('#logoFileInput', $logoPertama)
                ->waitUntil(
                    "!document.getElementById('logoDraftState').classList.contains('hidden')",
                    10
                )
                ->click('#btnSaveLogoDraft')
                ->waitUntil(
                    "!document.getElementById('logoActiveState').classList.contains('hidden')",
                    15
                )
                ->assertSeeIn('#alertMessage', 'Logo organisasi berhasil diunggah!');

            $this->assertTrue($this->isHidden($browser, '#logoEmptyState'));
            $this->assertTrue($this->isHidden($browser, '#logoDraftState'));
            $this->assertFalse($this->isHidden($browser, '#logoActiveState'));

            $pathPertama = $profil->fresh()->logo_path;
            $this->assertNotNull($pathPertama);
            $this->uploadedPaths[] = $pathPertama;
            $this->assertTrue(Storage::disk('public')->exists($pathPertama));

            $previewSrc = (string) $browser->script("return document.getElementById('logoPreview').getAttribute('src') || '';")[0];
            $this->assertStringContainsString('/storage/logo/', $previewSrc);

            // Tunggu 1 detik agar timestamp nama file berbeda saat mengganti logo
            sleep(1);

            // F-09: Ganti logo dengan file kedua (draft -> simpan)
            $browser->attach('#logoFileInput', $logoKedua)
                ->waitUntil(
                    "!document.getElementById('logoDraftState').classList.contains('hidden')",
                    10
                )
                ->click('#btnSaveLogoDraft')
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
            $this->assertTrue($this->isHidden($browser, '#logoDraftState'));

            // PBI-09: Uji penolakan dimensi gambar terlalu kecil (< 64x64 px)
            $logoKecil = $this->buatFilePngSementara('logo_kecil_', 32, 32);
            $browser->attach('#logoFileInput', $logoKecil)
                ->waitUntil(
                    "document.getElementById('alertMessage').textContent.includes('Dimensi gambar')",
                    10
                )
                ->assertSeeIn('#alertMessage', 'minimal 64×64 px');

            $this->assertTrue($this->isHidden($browser, '#logoDraftState'));
        });

        $this->assertNull($profil->fresh()->logo_path);
    }

    public function test_pbi07_deskripsi_panjang_dapat_diperluas_dan_waktu_terakhir_diperbarui_tampil(): void
    {
        $deskripsiPanjang = str_repeat('KerjaKita menghubungkan mahasiswa berbakat dengan mitra industri profesional. ', 4);

        $profil = PenyediaProfileFactory::new()->create([
            'nama_organisasi' => 'PT Deskripsi Panjang',
            'kontak'          => '081234567899',
            'deskripsi'       => $deskripsiPanjang,
        ]);

        $this->browse(function (Browser $browser) use ($profil) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            $browser->assertSeeIn('#profileLastUpdated', 'Terakhir diperbarui:')
                ->assertSeeIn('#previewLastUpdated', 'Terakhir diperbarui:')
                ->assertPresent('#btnFocusEditForm')
                ->assertSeeIn('#previewKontak', '081234567899')
                ->assertSeeIn('#previewEmail', $profil->user->email);

            // Tombol Salin kontak tampil dan memberikan umpan balik "Tersalin"
            $this->assertFalse($this->isHidden($browser, '#btnCopyKontak'));
            $browser->click('#btnCopyKontak')
                ->waitForTextIn('#btnCopyKontak', 'Tersalin', 5);

            // Tombol Baca selengkapnya tampil untuk deskripsi panjang dan dapat di-toggle
            $this->assertFalse($this->isHidden($browser, '#btnTogglePreviewDeskripsi'));
            $browser->assertSeeIn('#btnTogglePreviewDeskripsi', 'Baca selengkapnya')
                ->click('#btnTogglePreviewDeskripsi')
                ->assertSeeIn('#btnTogglePreviewDeskripsi', 'Tampilkan ringkas')
                ->click('#btnTogglePreviewDeskripsi')
                ->assertSeeIn('#btnTogglePreviewDeskripsi', 'Baca selengkapnya');
        });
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
            $browser->click('#btnOpenDeleteLogo');
            $this->assertFalse($this->isHidden($browser, '#deleteLogoModal'));
            $browser->assertSeeIn('#deleteLogoModal', 'Hapus Logo Organisasi?')
                ->click('#btnCancelDeleteLogo');
            $this->assertTrue($this->isHidden($browser, '#deleteLogoModal'));

            // Buka modal lagi lalu konfirmasi hapus
            $browser->click('#btnOpenDeleteLogo');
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
            $browser->assertSeeIn('#logoDefaultInfo', 'Logo Default KerjaKita');

            $defaultSrc = (string) $browser->script("return document.getElementById('logoDefaultPreview').getAttribute('src') || '';")[0];
            $this->assertStringContainsString('images/kerjakita-icon.png', $defaultSrc);
        });

        $this->assertNull($profil->fresh()->logo_path);
        $this->assertFalse(Storage::disk('public')->exists($storagePath));
    }

    public function test_peringatan_muncul_saat_meninggalkan_halaman_dengan_perubahan_belum_disimpan(): void
    {
        $profil = PenyediaProfileFactory::new()->create([
            'nama_organisasi' => 'PT Uji Peringatan',
            'kota'            => 'Bandung',
        ]);

        $this->browse(function (Browser $browser) use ($profil) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            // Ubah kota tanpa menyimpan
            $browser->clear('#kota')
                ->type('#kota', 'Surabaya');

            $this->assertFalse($this->isHidden($browser, '#unsavedBadge'));

            // Klik Kembali ke Dashboard -> modal peringatan muncul
            $browser->clickLink('← Kembali ke Dashboard');
            $this->assertFalse($this->isHidden($browser, '#unsavedChangesModal'));
            $browser->assertSeeIn('#unsavedChangesModal', 'Perubahan Belum Disimpan');

            // Klik Tetap di Halaman -> tetap di halaman profil
            $browser->click('#btnStayOnPage');
            $this->assertTrue($this->isHidden($browser, '#unsavedChangesModal'));
            $browser->assertRouteIs('penyedia.profil');

            // Klik Kembali ke Dashboard lagi lalu klik Tinggalkan -> pindah ke dashboard
            $browser->clickLink('← Kembali ke Dashboard')
                ->click('#btnLeavePage')
                ->waitForRoute('dashboard')
                ->assertRouteIs('dashboard');
        });
    }

    public function test_pbi23_profil_kosong_menampilkan_empty_state_logo_default_dan_verifikasi(): void
    {
        $profil = PenyediaProfileFactory::new()->minimal()->create([
            'nama_organisasi'   => 'PT Mitra Pemula',
            'logo_path'         => null,
            'status_verifikasi' => 'pending',
        ]);

        $this->browse(function (Browser $browser) use ($profil) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            // Empty state onboarding tampil untuk profil baru/minimal + banner status verifikasi + progressbar a11y
            $this->assertFalse($this->isHidden($browser, '#profileEmptyBanner'));
            $this->assertFalse($this->isHidden($browser, '#verificationStatusBanner'));
            $browser->assertSeeIn('#profileEmptyBanner', 'Profil Organisasi Anda Masih Kosong')
                ->assertSeeIn('#verificationStatusBanner', 'Menunggu Verifikasi')
                ->assertSeeIn('#previewVerificationBadge', 'Menunggu Verifikasi')
                ->assertSeeIn('#previewLogoPlaceholder', 'PM');

            $progressNow = (string) $browser->script("return document.getElementById('completenessProgressbar').getAttribute('aria-valuenow');")[0];
            $this->assertSame('13', $progressNow);

            // Gambar logo tersembunyi sampai penyedia mengunggah logo
            $this->assertTrue($this->isHidden($browser, '#previewLogoImg'));
            $this->assertFalse($this->isHidden($browser, '#previewLogoPlaceholder'));

            // Begitu mengisi salah satu kolom opsional, empty state otomatis tersembunyi
            $browser->type('#kota', 'Bandung');
            $this->assertTrue($this->isHidden($browser, '#profileEmptyBanner'));
        });
    }

    public function test_pbi23_error_state_dan_tombol_muat_ulang_serta_aksesibilitas_validasi(): void
    {
        $profil = PenyediaProfileFactory::new()->terverifikasi()->create([
            'nama_organisasi' => 'PT Aksesibel Nusantara',
            'kota'            => 'Bandung',
        ]);

        $this->browse(function (Browser $browser) use ($profil) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            // Banner status Terverifikasi tampil sesuai database
            $browser->assertSeeIn('#verificationStatusBanner', 'Terverifikasi');

            // Uji aria-invalid saat input wajib dikosongkan
            $browser->clear('#nama_organisasi')
                ->click('#btnSaveProfile')
                ->waitUntil("!document.getElementById('err_nama_organisasi').classList.contains('hidden')", 10);

            $ariaInvalid = (string) $browser->script("return document.getElementById('nama_organisasi').getAttribute('aria-invalid');")[0];
            $this->assertSame('true', $ariaInvalid);

            // Simulasikan gagal memuat data API -> error state tampil, lalu pulihkan & klik Coba Muat Ulang
            $browser->script("window.__origAxiosCreate = axios.create; axios.create = () => ({ get: () => Promise.reject({ response: { data: { message: 'Koneksi server terputus.' } } }) }); document.getElementById('btnRetryFetchProfile').click();");

            $browser->waitUntil("!document.getElementById('profileErrorState').classList.contains('hidden')", 15)
                ->assertSeeIn('#profileErrorState', 'Gagal Memuat Data Profil Organisasi')
                ->assertSeeIn('#profileErrorMessage', 'Koneksi server terputus.');

            $browser->script("axios.create = window.__origAxiosCreate;");
            $browser->click('#btnRetryFetchProfile');
            $this->tungguProfilDimuat($browser);

            $this->assertTrue($this->isHidden($browser, '#profileErrorState'));
            $browser->assertInputValue('#nama_organisasi', 'PT Aksesibel Nusantara');
        });
    }

    public function test_pbi23_konsistensi_identitas_dan_logo_mitra_di_dashboard_dan_halaman_mahasiswa(): void
    {
        $storagePath = 'logo/dusk_konsisten_' . uniqid() . '.png';
        Storage::disk('public')->put($storagePath, base64_decode(self::TINY_PNG_BASE64));
        $this->uploadedPaths[] = $storagePath;

        $profil = PenyediaProfileFactory::new()->terverifikasi()->denganLogo($storagePath)->create([
            'nama_organisasi' => 'PT Harmoni Digital',
            'bidang_usaha'    => 'AI & Data Science',
            'kota'            => 'Bandung',
            'deskripsi'       => 'Riset kecerdasan buatan untuk talenta mahasiswa.',
        ]);

        $kategori = \App\Models\KategoriLowongan::factory()->bernama('Data')->create();
        \App\Models\Lowongan::factory()->create([
            'penyedia_id'  => $profil->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'ML Engineer Intern',
            'status_aktif' => true,
        ]);

        $mahasiswa = MahasiswaProfileFactory::new()->create();

        $this->browse(function (Browser $browser) use ($profil, $mahasiswa, $storagePath) {
            // 1. Cek konsistensi di Dashboard Penyedia (navbar, hero banner, dan kartu profil)
            $browser->loginAs($profil->user)
                ->visit('/dashboard')
                ->assertSeeIn('nav', 'PT Harmoni Digital')
                ->assertSeeIn('h1', 'PT Harmoni Digital')
                ->assertSee('AI & Data Science')
                ->assertSee('Bandung');

            // 2. Cek konsistensi di Halaman Pencarian Lowongan Mahasiswa (kartu & panel detail)
            $browser->loginAs($mahasiswa->user)
                ->visit('/mahasiswa/lowongan')
                ->waitForText('ML Engineer Intern', 15)
                ->assertSee('PT Harmoni Digital')
                ->assertSee('AI & Data Science')
                ->assertPresent('img[src*="' . $storagePath . '"]')
                ->waitForText('Riset kecerdasan buatan untuk talenta mahasiswa.', 15)
                ->assertSeeIn('#detailCompanyName', 'PT Harmoni Digital')
                ->assertSeeIn('#detailCompanyIndustry', 'AI & Data Science')
                ->assertSeeIn('#companyAboutDescription', 'Riset kecerdasan buatan untuk talenta mahasiswa.');

            $detailLogoSrc = (string) $browser->script("return document.getElementById('detailCompanyLogo').getAttribute('src') || '';")[0];
            $this->assertStringContainsString($storagePath, $detailLogoSrc);
        });
    }

    public function test_pbi09_crop_persegi_dan_logo_lama_tetap_tampil_saat_penggantian_gagal(): void
    {
        $logoLamaPath = 'logo/dusk_lama_' . uniqid() . '.png';
        $tmpLama = $this->buatFilePngSementara('lama_', 120, 120);
        Storage::disk('public')->put($logoLamaPath, file_get_contents($tmpLama));
        $this->uploadedPaths[] = $logoLamaPath;

        $profil = PenyediaProfileFactory::new()->denganLogo($logoLamaPath)->create([
            'nama_organisasi' => 'PT Uji Crop Logo',
        ]);

        // Gambar persegi panjang 200x100 agar opsi crop rasio 1:1 muncul
        $logoPersegiPanjang = $this->buatFilePngSementara('rect_', 200, 100);

        $this->browse(function (Browser $browser) use ($profil, $logoPersegiPanjang, $logoLamaPath) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            $browser->attach('#logoFileInput', $logoPersegiPanjang)
                ->waitUntil("!document.getElementById('logoDraftState').classList.contains('hidden')", 10)
                ->assertSeeIn('#logoDraftMeta', '200×100 px')
                ->assertSeeIn('#logoDraftShapePreview', 'Persegi')
                ->assertSeeIn('#logoDraftShapePreview', 'Lingkaran');

            // Pratinjau persegi & lingkaran memakai object-contain agar rasio gambar terjaga
            $draftShapeFits = $browser->script("return [
                getComputedStyle(document.getElementById('logoDraftSquarePreview')).objectFit,
                getComputedStyle(document.getElementById('logoDraftCirclePreview')).objectFit
            ];")[0];
            $this->assertSame(['contain', 'contain'], $draftShapeFits);

            // Opsi crop 1:1 tampil karena gambar tidak persegi
            $this->assertFalse($this->isHidden($browser, '#logoCropToggleWrap'));

            // Centang crop 1:1 -> dimensi draft berubah menjadi 100×100 px
            $browser->check('#chkCropSquareLogo')
                ->waitUntil("document.getElementById('logoDraftMeta').textContent.includes('100×100 px')", 10)
                ->assertSeeIn('#logoDraftMeta', '1:1');

            // Simulasikan kegagalan server saat mengganti logo -> error jelas tampil & logo lama tetap tersedia
            $browser->script("window.__origAxiosLogo = axios.create; axios.create = () => ({ post: () => Promise.reject({ response: { data: { message: 'Server penyimpanan sibuk.' } } }) });");

            $browser->click('#btnSaveLogoDraft')
                ->waitUntil("!document.getElementById('logoActiveState').classList.contains('hidden')", 15)
                ->assertSeeIn('#alertMessage', 'Server penyimpanan sibuk.');

            $browser->script("axios.create = window.__origAxiosLogo;");

            $previewSrc = (string) $browser->script("return document.getElementById('logoPreview').getAttribute('src') || '';")[0];
            $activeSquareSrc = (string) $browser->script("return document.getElementById('logoActiveSquarePreview').getAttribute('src') || '';")[0];
            $activeCircleSrc = (string) $browser->script("return document.getElementById('logoActiveCirclePreview').getAttribute('src') || '';")[0];
            $this->assertStringContainsString($logoLamaPath, $previewSrc);
            $this->assertStringContainsString($logoLamaPath, $activeSquareSrc);
            $this->assertStringContainsString($logoLamaPath, $activeCircleSrc);
        });

        $this->assertSame($logoLamaPath, $profil->fresh()->logo_path);
        $this->assertTrue(Storage::disk('public')->exists($logoLamaPath));
    }

    public function test_pbi07_empty_state_preview_dan_responsif_desktop_tablet_mobile(): void
    {
        $profil = PenyediaProfileFactory::new()->minimal()->create([
            'nama_organisasi' => 'PT Mitra Responsif Nusantara Indonesia Jaya',
            'logo_path'       => null,
        ]);

        $this->browse(function (Browser $browser) use ($profil) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            // Profil kosong menampilkan pesan informatif (bukan error) di pratinjau
            $this->assertFalse($this->isHidden($browser, '#previewEmptyInfoNotice'));
            $browser->assertSeeIn('#previewEmptyInfoNotice', 'Belum ada informasi lengkap profil organisasi.');

            // Uji tata letak responsif tanpa horizontal overflow di desktop, tablet, dan smartphone
            foreach ([[1280, 900], [768, 1024], [375, 812]] as [$width, $height]) {
                $browser->resize($width, $height);
                $overflow = (int) $browser->script('return document.documentElement.scrollWidth - document.documentElement.clientWidth;')[0];
                $this->assertLessThanOrEqual(
                    1,
                    $overflow,
                    "Halaman tidak boleh memiliki horizontal overflow pada ukuran layar {$width}x{$height} (selisih: {$overflow}px)"
                );
            }

            // Kembalikan ukuran desktop dan pastikan notice kosong hilang saat data mulai dilengkapi
            $browser->resize(1280, 900)
                ->type('#kota', 'Bandung');
            $this->assertTrue($this->isHidden($browser, '#previewEmptyInfoNotice'));
        });
    }

    public function test_pbi08_counter_batas_karakter_simpan_gagal_dan_navigasi_tanpa_peringatan(): void
    {
        $profil = PenyediaProfileFactory::new()->create([
            'nama_organisasi' => 'PT Uji Karakter',
            'kota'            => 'Bandung',
            'deskripsi'       => 'Deskripsi awal organisasi.',
        ]);

        $this->browse(function (Browser $browser) use ($profil) {
            $browser->loginAs($profil->user)
                ->visit('/penyedia/profil');

            $this->tungguProfilDimuat($browser);

            // Counter nama organisasi tampil sesuai panjang teks awal
            $browser->assertSeeIn('#namaOrganisasiCounter', strlen('PT Uji Karakter') . ' / 255 karakter');

            // Uji melebihi batas 255 karakter pada nama organisasi dan 2000 karakter pada deskripsi
            $browser->script("
                const namaEl = document.getElementById('nama_organisasi');
                namaEl.value = 'A'.repeat(260);
                namaEl.dispatchEvent(new Event('input', { bubbles: true }));

                const descEl = document.getElementById('deskripsi');
                descEl.value = 'B'.repeat(2005);
                descEl.dispatchEvent(new Event('input', { bubbles: true }));
            ");

            $browser->assertSeeIn('#namaOrganisasiCounter', '260 / 255 karakter')
                ->assertSeeIn('#err_nama_organisasi', 'Nama organisasi maksimal 255 karakter.')
                ->assertSeeIn('#deskripsiCounter', '2005 / 2000 karakter')
                ->assertSeeIn('#err_deskripsi', 'Deskripsi maksimal 2000 karakter.');

            // Batalkan perubahan mengembalikan nilai dan counter ke data awal
            $browser->click('#btnResetChanges')
                ->assertInputValue('#nama_organisasi', 'PT Uji Karakter')
                ->assertSeeIn('#namaOrganisasiCounter', strlen('PT Uji Karakter') . ' / 255 karakter');

            // Simulasikan kegagalan simpan dari server -> error tampil dan input pengguna tetap dipertahankan
            $browser->clear('#kota')
                ->type('#kota', 'Semarang')
                ->script("window.__origAxiosSave = axios.create; axios.create = () => ({ put: () => Promise.reject({ response: { status: 500, data: { message: 'Gagal menyimpan ke server.' } } }) });");

            $browser->click('#btnSaveProfile')
                ->click('#btnConfirmSaveProfile')
                ->waitUntil("!document.getElementById('alertContainer').classList.contains('hidden')", 15)
                ->assertSeeIn('#alertMessage', 'Gagal menyimpan ke server.')
                ->assertInputValue('#kota', 'Semarang');

            $browser->script("axios.create = window.__origAxiosSave;");

            // Batalkan perubahan -> tidak ada perubahan tersisa -> klik Kembali ke Dashboard langsung pindah TANPA modal peringatan
            $browser->click('#btnResetChanges');
            $this->assertTrue($this->isHidden($browser, '#unsavedBadge'));

            $browser->clickLink('← Kembali ke Dashboard')
                ->waitForRoute('dashboard')
                ->assertRouteIs('dashboard');
        });

        // Database tetap utuh karena gagal simpan dan dibatalkan
        $this->assertSame('Bandung', $profil->fresh()->kota);
    }
}
