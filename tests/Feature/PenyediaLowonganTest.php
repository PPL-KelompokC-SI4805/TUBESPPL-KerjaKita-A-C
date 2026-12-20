<?php

namespace Tests\Feature;

use App\Models\KategoriLowongan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\PenyediaProfile;
use App\Models\User;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian manajemen lowongan dari sisi penyedia melalui halaman web (F-10, F-11, F-12, PBI-24).
 */
class PenyediaLowonganTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected PenyediaProfile $penyedia;
    protected KategoriLowongan $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategori = KategoriLowongan::factory()->bernama('Teknologi Informasi')->create();
        $this->penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Pemilik']);
        $this->user     = $this->penyedia->user;
    }

    private function dataLowongan(array $override = []): array
    {
        return array_merge([
            'judul_posisi'     => 'Backend Developer Intern',
            'kategori_id'      => $this->kategori->id,
            'jenis_pekerjaan'  => 'magang',
            'tipe_lokasi'      => 'hybrid',
            'lokasi_kota'      => 'Bandung',
            'waktu_kerja'               => '20 Jam/Minggu',
            'tanggal_mulai_pendaftaran' => now()->toDateString(),
            'tanggal_deadline'          => now()->addDays(14)->toDateString(),
            'deskripsi'        => 'Membangun REST API dengan Laravel.',
            'persyaratan'      => 'Menguasai PHP dan MySQL.',
            'kompensasi'       => 'Rp 2.000.000 / bln',
        ], $override);
    }

    private function lowonganMilikSendiri(array $attr = []): Lowongan
    {
        return Lowongan::factory()->create($attr + [
            'penyedia_id' => $this->penyedia->id,
            'kategori_id' => $this->kategori->id,
        ]);
    }

    private function lowonganMilikOrangLain(): Lowongan
    {
        return Lowongan::factory()->create(['kategori_id' => $this->kategori->id]);
    }

    // ───────── Daftar & detail ─────────

    public function test_penyedia_dapat_melihat_daftar_lowongannya(): void
    {
        $this->lowonganMilikSendiri(['judul_posisi' => 'Lowongan Saya']);

        $this->actingAs($this->user)
            ->get('/penyedia/lowongan')
            ->assertOk()
            ->assertSee('Lowongan Saya');
    }

    public function test_daftar_tidak_menampilkan_lowongan_penyedia_lain(): void
    {
        Lowongan::factory()->create(['judul_posisi' => 'Lowongan Rahasia Pesaing']);

        $this->actingAs($this->user)
            ->get('/penyedia/lowongan')
            ->assertOk()
            ->assertDontSee('Lowongan Rahasia Pesaing');
    }

    public function test_penyedia_tanpa_profil_dialihkan_ke_halaman_profil(): void
    {
        $tanpaProfil = User::factory()->create(['role' => 'penyedia']);

        $this->actingAs($tanpaProfil)
            ->get('/penyedia/lowongan')
            ->assertRedirect(route('penyedia.profil'))
            ->assertSessionHas('error');
    }

    public function test_penyedia_dapat_melihat_detail_lowongannya(): void
    {
        $lowongan = $this->lowonganMilikSendiri(['judul_posisi' => 'Detail Lowongan Ini']);

        $this->actingAs($this->user)
            ->get("/penyedia/lowongan/{$lowongan->id}")
            ->assertOk()
            ->assertSee('Detail Lowongan Ini');
    }

    public function test_detail_lowongan_penyedia_lain_menghasilkan_404(): void
    {
        $lain = $this->lowonganMilikOrangLain();

        $this->actingAs($this->user)
            ->get("/penyedia/lowongan/{$lain->id}")
            ->assertNotFound();
    }

    // ───────── F-10: Tambah lowongan ─────────

    public function test_halaman_tambah_lowongan_dapat_dibuka(): void
    {
        $this->actingAs($this->user)
            ->get('/penyedia/lowongan/tambah')
            ->assertOk()
            ->assertSee('Teknologi Informasi');
    }

    public function test_penyedia_dapat_menambah_lowongan(): void
    {
        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan())
            ->assertRedirect(route('penyedia.lowongan.index'))
            ->assertSessionHas('success', 'Lowongan berhasil ditambahkan.');

        $this->assertDatabaseHas('lowongan', [
            'penyedia_id'  => $this->penyedia->id,
            'judul_posisi' => 'Backend Developer Intern',
            'status_aktif' => true,
        ]);
    }

    public function test_tambah_lowongan_gagal_tanpa_judul(): void
    {
        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan(['judul_posisi' => '']))
            ->assertSessionHasErrors('judul_posisi');

        $this->assertDatabaseCount('lowongan', 0);
    }

    public function test_tambah_lowongan_gagal_jika_kategori_tidak_ada(): void
    {
        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan(['kategori_id' => 9999]))
            ->assertSessionHasErrors('kategori_id');
    }

    public function test_tambah_lowongan_gagal_jika_jenis_pekerjaan_tidak_valid(): void
    {
        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan(['jenis_pekerjaan' => 'full_time']))
            ->assertSessionHasErrors('jenis_pekerjaan');
    }

    public function test_tambah_lowongan_gagal_jika_tipe_lokasi_tidak_valid(): void
    {
        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan(['tipe_lokasi' => 'luar_angkasa']))
            ->assertSessionHasErrors('tipe_lokasi');
    }

    public function test_tanggal_deadline_tidak_boleh_di_masa_lalu(): void
    {
        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan([
                'tanggal_deadline' => now()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('tanggal_deadline');

        $this->assertDatabaseCount('lowongan', 0);
    }

    public function test_tanggal_deadline_wajib_diisi(): void
    {
        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan(['tanggal_deadline' => '']))
            ->assertSessionHasErrors('tanggal_deadline');
    }

    public function test_tanggal_deadline_hari_ini_diperbolehkan(): void
    {
        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan([
                'tanggal_deadline' => now()->toDateString(),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('lowongan', 1);
    }

    public function test_tanggal_deadline_tepat_tiga_bulan_dari_tanggal_mulai_diperbolehkan(): void
    {
        $mulai = now()->toDateString();
        $tepatTigaBulan = now()->addMonthsNoOverflow(3)->toDateString();

        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan([
                'tanggal_mulai_pendaftaran' => $mulai,
                'tanggal_deadline'          => $tepatTigaBulan,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('lowongan', 1);
    }

    public function test_tanggal_deadline_melebihi_tiga_bulan_ditolak_saat_tambah(): void
    {
        $mulai = now()->toDateString();
        $lewatTigaBulan = now()->addMonthsNoOverflow(3)->addDay()->toDateString();

        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan([
                'tanggal_mulai_pendaftaran' => $mulai,
                'tanggal_deadline'          => $lewatTigaBulan,
            ]))
            ->assertSessionHasErrors('tanggal_deadline');

        $this->assertDatabaseCount('lowongan', 0);
    }

    // ───────── F-11: Ubah lowongan ─────────

    public function test_halaman_edit_lowongan_dapat_dibuka_pemilik(): void
    {
        $lowongan = $this->lowonganMilikSendiri(['judul_posisi' => 'Akan Diedit']);

        $this->actingAs($this->user)
            ->get("/penyedia/lowongan/{$lowongan->id}/edit")
            ->assertOk()
            ->assertSee('Akan Diedit');
    }

    public function test_halaman_edit_lowongan_penyedia_lain_404(): void
    {
        $lain = $this->lowonganMilikOrangLain();

        $this->actingAs($this->user)
            ->get("/penyedia/lowongan/{$lain->id}/edit")
            ->assertNotFound();
    }

    public function test_penyedia_dapat_memperbarui_lowongan(): void
    {
        $lowongan = $this->lowonganMilikSendiri();

        $this->actingAs($this->user)
            ->put("/penyedia/lowongan/{$lowongan->id}", $this->dataLowongan([
                'judul_posisi' => 'Judul Sudah Diubah',
                'tipe_lokasi'  => 'remote',
            ]))
            ->assertRedirect(route('penyedia.lowongan.show', $lowongan->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('lowongan', [
            'id'           => $lowongan->id,
            'judul_posisi' => 'Judul Sudah Diubah',
            'tipe_lokasi'  => 'remote',
        ]);
    }

    public function test_penyedia_tidak_dapat_memperbarui_lowongan_orang_lain(): void
    {
        $lain = $this->lowonganMilikOrangLain();

        $this->actingAs($this->user)
            ->put("/penyedia/lowongan/{$lain->id}", $this->dataLowongan(['judul_posisi' => 'Dibajak']))
            ->assertNotFound();

        $this->assertDatabaseMissing('lowongan', ['judul_posisi' => 'Dibajak']);
    }

    public function test_update_ditolak_jika_deadline_melebihi_tiga_bulan_dari_tanggal_mulai(): void
    {
        $lowongan = $this->lowonganMilikSendiri();
        $mulai = now()->toDateString();
        $deadlineAsli = $lowongan->tanggal_deadline?->toDateString();

        $this->actingAs($this->user)
            ->put("/penyedia/lowongan/{$lowongan->id}", $this->dataLowongan([
                'tanggal_mulai_pendaftaran' => $mulai,
                'tanggal_deadline'          => now()->addMonthsNoOverflow(3)->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('tanggal_deadline');

        $this->assertSame($deadlineAsli, $lowongan->fresh()->tanggal_deadline?->toDateString());
    }

    // ───────── F-12: Tutup / aktifkan & hapus ─────────

    public function test_toggle_status_menutup_lowongan_aktif(): void
    {
        $lowongan = $this->lowonganMilikSendiri(['status_aktif' => true]);

        $this->actingAs($this->user)
            ->patch("/penyedia/lowongan/{$lowongan->id}/status")
            ->assertRedirect(route('penyedia.lowongan.index'))
            ->assertSessionHas('success', 'Lowongan berhasil ditutup.');

        $this->assertFalse($lowongan->fresh()->status_aktif);
    }

    public function test_toggle_status_mengaktifkan_kembali_lowongan_tertutup(): void
    {
        $lowongan = $this->lowonganMilikSendiri(['status_aktif' => false]);

        $this->actingAs($this->user)
            ->patch("/penyedia/lowongan/{$lowongan->id}/status")
            ->assertSessionHas('success', 'Lowongan berhasil diaktifkan kembali.');

        $this->assertTrue($lowongan->fresh()->status_aktif);
    }

    public function test_toggle_status_lowongan_orang_lain_404(): void
    {
        $lain = $this->lowonganMilikOrangLain();

        $this->actingAs($this->user)
            ->patch("/penyedia/lowongan/{$lain->id}/status")
            ->assertNotFound();

        $this->assertTrue($lain->fresh()->status_aktif);
    }

    public function test_lowongan_kedaluwarsa_otomatis_ditutup_saat_daftar_dibuka(): void
    {
        $expired = $this->lowonganMilikSendiri([
            'judul_posisi'     => 'Lowongan Lewat Deadline',
            'tanggal_deadline' => now()->subDay()->toDateString(),
            'status_aktif'     => true,
        ]);

        $this->actingAs($this->user)
            ->get('/penyedia/lowongan')
            ->assertOk()
            ->assertSee('Lowongan Lewat Deadline')
            ->assertSee('Ditutup');

        $this->assertFalse($expired->fresh()->status_aktif);
    }

    public function test_update_dengan_deadline_lewat_otomatis_menutup_lowongan(): void
    {
        $lowongan = $this->lowonganMilikSendiri(['status_aktif' => true]);

        $this->actingAs($this->user)
            ->put("/penyedia/lowongan/{$lowongan->id}", $this->dataLowongan([
                'tanggal_mulai_pendaftaran' => now()->subDays(5)->toDateString(),
                'tanggal_deadline'          => now()->subDay()->toDateString(),
            ]))
            ->assertRedirect(route('penyedia.lowongan.show', $lowongan->id));

        $this->assertFalse($lowongan->fresh()->status_aktif);
    }

    public function test_lowongan_kedaluwarsa_tidak_dapat_diaktifkan_sebelum_deadline_diperbarui(): void
    {
        $expired = $this->lowonganMilikSendiri([
            'tanggal_deadline' => now()->subDay()->toDateString(),
            'status_aktif'     => false,
        ]);

        $this->actingAs($this->user)
            ->patch("/penyedia/lowongan/{$expired->id}/status")
            ->assertRedirect(route('penyedia.lowongan.index'))
            ->assertSessionHas('error');

        $this->assertFalse($expired->fresh()->status_aktif);
    }

    public function test_halaman_daftar_dan_detail_menampilkan_bulan_bahasa_indonesia(): void
    {
        $lowongan = $this->lowonganMilikSendiri([
            'judul_posisi'              => 'QA Automation Intern',
            'tanggal_mulai_pendaftaran' => '2027-08-25',
            'tanggal_deadline'          => '2027-10-15',
            'status_aktif'              => true,
        ]);

        $this->actingAs($this->user)
            ->get('/penyedia/lowongan')
            ->assertOk()
            ->assertSee('25 Agt 2027')
            ->assertSee('15 Okt 2027');

        $this->actingAs($this->user)
            ->get("/penyedia/lowongan/{$lowongan->id}")
            ->assertOk()
            ->assertSee('25 Agustus 2027')
            ->assertSee('15 Oktober 2027');
    }

    public function test_penyedia_dapat_mengisi_nama_perusahaan_bebas_saat_tambah_dan_edit_lowongan(): void
    {
        $this->actingAs($this->user)
            ->post('/penyedia/lowongan', $this->dataLowongan([
                'judul_posisi'    => 'Product Designer',
                'nama_perusahaan' => 'PT Kreatif Bebas Mandiri',
            ]))
            ->assertRedirect(route('penyedia.lowongan.index'));

        $lowongan = Lowongan::where('judul_posisi', 'Product Designer')->firstOrFail();
        $this->assertSame('PT Kreatif Bebas Mandiri', $lowongan->nama_perusahaan);
        $this->assertSame('PT Kreatif Bebas Mandiri', $lowongan->namaPerusahaanTampil());

        $this->actingAs($this->user)
            ->get('/penyedia/lowongan')
            ->assertOk()
            ->assertSee('PT Kreatif Bebas Mandiri');

        $this->actingAs($this->user)
            ->get("/penyedia/lowongan/{$lowongan->id}")
            ->assertOk()
            ->assertSee('PT Kreatif Bebas Mandiri');

        $this->actingAs($this->user)
            ->put("/penyedia/lowongan/{$lowongan->id}", $this->dataLowongan([
                'judul_posisi'    => 'Product Designer',
                'nama_perusahaan' => 'CV Bintang Terang',
            ]))
            ->assertRedirect(route('penyedia.lowongan.show', $lowongan->id));

        $this->assertSame('CV Bintang Terang', $lowongan->fresh()->nama_perusahaan);
    }

    public function test_mahasiswa_melihat_nama_perusahaan_khusus_lowongan_dan_bisa_mencarinya(): void
    {
        $mhs = MahasiswaProfileFactory::new()->lengkap()->create();

        Lowongan::factory()->create([
            'penyedia_id'     => $this->penyedia->id,
            'kategori_id'     => $this->kategori->id,
            'nama_perusahaan' => 'PT Nusantara Ekspres',
            'judul_posisi'    => 'Backend Laravel Intern',
            'status_aktif'    => true,
        ]);

        $this->actingAs($mhs->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('PT Nusantara Ekspres');

        $this->actingAs($mhs->user)
            ->getJson('/api/mahasiswa/lowongan?keyword=Nusantara+Ekspres')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_perusahaan', 'PT Nusantara Ekspres');
    }

    public function test_penyedia_melihat_jumlah_pelamar_di_dashboard_daftar_dan_detail(): void
    {
        $lowonganSatu = $this->lowonganMilikSendiri(['judul_posisi' => 'Backend Engineer']);
        $lowonganDua = $this->lowonganMilikSendiri(['judul_posisi' => 'Frontend Engineer']);

        $mhs1 = MahasiswaProfileFactory::new()->create();
        $mhs2 = MahasiswaProfileFactory::new()->create();
        $mhs3 = MahasiswaProfileFactory::new()->create();
        $mhsBatal = MahasiswaProfileFactory::new()->create();

        Lamaran::create([
            'lowongan_id'    => $lowonganSatu->id,
            'mahasiswa_id'   => $mhs1->id,
            'status_lamaran' => Lamaran::STATUS_TERKIRIM,
        ]);
        Lamaran::create([
            'lowongan_id'    => $lowonganSatu->id,
            'mahasiswa_id'   => $mhs2->id,
            'status_lamaran' => Lamaran::STATUS_DITINJAU,
        ]);
        Lamaran::create([
            'lowongan_id'    => $lowonganSatu->id,
            'mahasiswa_id'   => $mhsBatal->id,
            'status_lamaran' => Lamaran::STATUS_DIBATALKAN,
        ]);
        Lamaran::create([
            'lowongan_id'    => $lowonganDua->id,
            'mahasiswa_id'   => $mhs3->id,
            'status_lamaran' => Lamaran::STATUS_DITERIMA,
        ]);

        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan Lowongan & Pelamar Masuk', false)
            ->assertSee('2 Pelamar')
            ->assertSee('1 Pelamar');

        $this->actingAs($this->user)
            ->getJson('/penyedia/pelamar/ringkasan')
            ->assertOk()
            ->assertJsonPath('data.total_pelamar', 3)
            ->assertJsonPath('data.pelamar_terkirim', 1)
            ->assertJsonPath('data.pelamar_ditinjau', 1)
            ->assertJsonPath('data.pelamar_diterima', 1)
            ->assertJsonPath('data.total_lowongan', 2);

        $this->actingAs($this->user)
            ->get('/penyedia/lowongan')
            ->assertOk()
            ->assertSee('Total Pelamar Masuk: 3 Pelamar')
            ->assertSee('2 Pelamar')
            ->assertSee('1 Pelamar');

        $this->actingAs($this->user)
            ->get("/penyedia/lowongan/{$lowonganSatu->id}")
            ->assertOk()
            ->assertSee('Jumlah Pelamar Masuk')
            ->assertSee('2 Pelamar')
            ->assertSee('Lihat Pelamar (2)');
    }

    public function test_mahasiswa_tidak_dapat_mengakses_endpoint_ringkasan_pelamar_penyedia(): void
    {
        $mhs = MahasiswaProfileFactory::new()->create()->user;

        $this->actingAs($mhs)
            ->getJson('/penyedia/pelamar/ringkasan')
            ->assertForbidden();
    }

    public function test_penyedia_dapat_menghapus_lowongan(): void
    {
        $lowongan = $this->lowonganMilikSendiri();

        $this->actingAs($this->user)
            ->delete("/penyedia/lowongan/{$lowongan->id}")
            ->assertRedirect(route('penyedia.lowongan.index'))
            ->assertSessionHas('success', 'Lowongan berhasil dihapus.');

        $this->assertDatabaseMissing('lowongan', ['id' => $lowongan->id]);
    }

    public function test_penyedia_tidak_dapat_menghapus_lowongan_orang_lain(): void
    {
        $lain = $this->lowonganMilikOrangLain();

        $this->actingAs($this->user)
            ->delete("/penyedia/lowongan/{$lain->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('lowongan', ['id' => $lain->id]);
    }

    // ───────── Hak akses ─────────

    public function test_mahasiswa_tidak_dapat_mengakses_manajemen_lowongan(): void
    {
        $mhs = MahasiswaProfileFactory::new()->create()->user;

        $this->actingAs($mhs)->get('/penyedia/lowongan')->assertForbidden();
        $this->actingAs($mhs)->post('/penyedia/lowongan', $this->dataLowongan())->assertForbidden();

        $this->assertDatabaseCount('lowongan', 0);
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/penyedia/lowongan')->assertRedirect('/login');
        $this->post('/penyedia/lowongan', $this->dataLowongan())->assertRedirect('/login');
    }
}
