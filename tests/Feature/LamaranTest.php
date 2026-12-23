<?php

namespace Tests\Feature;

use App\Models\KategoriLowongan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\MahasiswaProfile;
use App\Models\PenyediaProfile;
use App\Models\User;
use Database\Factories\MahasiswaProfileFactory;
use Database\Factories\PenyediaProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LamaranTest extends TestCase
{
    use RefreshDatabase;

    protected User $mhsUser;
    protected MahasiswaProfile $mhs;
    protected User $penyediaUser;
    protected PenyediaProfile $penyedia;
    protected Lowongan $lowongan;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $kategori = KategoriLowongan::factory()->bernama('Software')->create();

        $this->penyedia = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Maju']);
        $this->penyediaUser = $this->penyedia->user;

        Storage::disk('public')->put('cv/cv_1.pdf', 'dummy');
        $this->mhsUser = User::factory()->create(['email' => 'mhs@x.com', 'role' => 'mahasiswa']);
        $this->mhs = MahasiswaProfileFactory::new()->denganCv('cv/cv_1.pdf')->create([
            'user_id'            => $this->mhsUser->id,
            'nama_lengkap'       => 'Mhs Satu',
            'nim'                => '102022400199',
            'universitas'        => 'Telkom University',
            'program_studi'      => 'Sistem Informasi',
            'keahlian'           => 'Laravel, PHP, MySQL',
            'ketersediaan_waktu' => '20 jam/minggu',
        ]);

        $this->lowongan = Lowongan::factory()->magang()->remote()->create([
            'penyedia_id'  => $this->penyedia->id,
            'kategori_id'  => $kategori->id,
            'judul_posisi' => 'Backend Intern',
        ]);
    }

    private function lamar(array $extra = [])
    {
        Sanctum::actingAs($this->mhsUser);
        return $this->postJson('/api/mahasiswa/lamaran', ['lowongan_id' => $this->lowongan->id] + $extra);
    }

    public function test_mahasiswa_bisa_mengajukan_lamaran(): void
    {
        $this->lamar(['surat_lamaran' => 'Saya tertarik'])
            ->assertCreated()
            ->assertJsonPath('data.status_lamaran', 'Terkirim');

        $this->assertDatabaseHas('lamaran', ['mahasiswa_id' => $this->mhs->id, 'lowongan_id' => $this->lowongan->id]);
    }

    public function test_pengajuan_gagal_tanpa_cv(): void
    {
        $this->mhs->update(['cv_file_path' => null]);
        $this->lamar()->assertStatus(422)->assertJsonValidationErrors('cv');
    }

    public function test_pengajuan_gagal_jika_profil_wajib_belum_lengkap(): void
    {
        $this->mhs->update([
            'keahlian'           => null,
            'ketersediaan_waktu' => null,
        ]);

        $this->lamar()
            ->assertStatus(422)
            ->assertJsonValidationErrors('profil');
    }

    public function test_tidak_bisa_melamar_dua_kali(): void
    {
        $this->lamar()->assertCreated();
        $this->lamar()->assertStatus(422)->assertJsonValidationErrors('lowongan_id');
    }

    public function test_tidak_bisa_melamar_lowongan_tertutup(): void
    {
        $this->lowongan->update(['status_aktif' => false]);
        $this->lamar()->assertStatus(422)->assertJsonValidationErrors('lowongan_id');
    }

    public function test_riwayat_hanya_menampilkan_lamaran_sendiri(): void
    {
        $this->lamar()->assertCreated();

        $lainProfile = MahasiswaProfileFactory::new()->create(['nama_lengkap' => 'Lain']);
        Lamaran::create(['mahasiswa_id' => $lainProfile->id, 'lowongan_id' => $this->lowongan->id]);

        Sanctum::actingAs($this->mhsUser);
        $this->getJson('/api/mahasiswa/lamaran')->assertOk()->assertJsonPath('total', 1);
    }

    public function test_ubah_lamaran(): void
    {
        $id = $this->lamar(['surat_lamaran' => 'lama'])->json('data.id');

        $this->putJson("/api/mahasiswa/lamaran/$id", ['surat_lamaran' => 'baru'])
            ->assertOk()->assertJsonPath('data.surat_lamaran', 'baru');
    }

    public function test_ubah_dan_batal_ditolak_jika_sudah_diproses(): void
    {
        $id = $this->lamar()->json('data.id');
        Lamaran::whereKey($id)->update(['status_lamaran' => 'Diterima']);

        $this->putJson("/api/mahasiswa/lamaran/$id", ['surat_lamaran' => 'x'])->assertStatus(422);
        $this->deleteJson("/api/mahasiswa/lamaran/$id")->assertStatus(422);
    }

    public function test_batal_lalu_bisa_melamar_lagi(): void
    {
        $id = $this->lamar()->json('data.id');

        $this->deleteJson("/api/mahasiswa/lamaran/$id")
            ->assertOk()->assertJsonPath('data.status_lamaran', 'Dibatalkan');

        $this->lamar()->assertCreated()->assertJsonPath('data.status_lamaran', 'Terkirim');
        $this->assertDatabaseCount('lamaran', 1);
    }

    public function test_tidak_bisa_mengakses_lamaran_milik_orang_lain(): void
    {
        $id = $this->lamar()->json('data.id');

        Sanctum::actingAs(MahasiswaProfileFactory::new()->create()->user);
        $this->getJson("/api/mahasiswa/lamaran/$id")->assertNotFound();
        $this->deleteJson("/api/mahasiswa/lamaran/$id")->assertNotFound();
    }

    public function test_penyedia_melihat_pelamar_lowongannya_tanpa_yang_dibatalkan(): void
    {
        $id = $this->lamar()->json('data.id');

        Sanctum::actingAs($this->penyediaUser);
        $this->getJson("/api/penyedia/lowongan/{$this->lowongan->id}/pelamar")
            ->assertOk()->assertJsonPath('total', 1);

        Sanctum::actingAs($this->mhsUser);
        $this->deleteJson("/api/mahasiswa/lamaran/$id");

        Sanctum::actingAs($this->penyediaUser);
        $this->getJson("/api/penyedia/lowongan/{$this->lowongan->id}/pelamar")->assertJsonPath('total', 0);
    }

    public function test_penyedia_lain_tidak_bisa_melihat_pelamar(): void
    {
        Sanctum::actingAs(PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Lain'])->user);
        $this->getJson("/api/penyedia/lowongan/{$this->lowongan->id}/pelamar")->assertNotFound();
    }

    public function test_mahasiswa_tidak_bisa_akses_endpoint_penyedia(): void
    {
        Sanctum::actingAs($this->mhsUser);
        $this->getJson("/api/penyedia/lowongan/{$this->lowongan->id}/pelamar")->assertForbidden();
    }

    // ───────── PBI-26: profil pelamar & unduh CV ─────────

    public function test_daftar_pelamar_memuat_profil_dan_penanda_cv(): void
    {
        $this->mhs->update(['universitas' => 'Telkom University', 'program_studi' => 'Sistem Informasi']);
        $this->lamar()->assertCreated();

        Sanctum::actingAs($this->penyediaUser);
        $this->getJson("/api/penyedia/lowongan/{$this->lowongan->id}/pelamar")
            ->assertOk()
            ->assertJsonPath('data.0.ada_cv', true)
            ->assertJsonPath('data.0.mahasiswa.email', 'mhs@x.com')
            ->assertJsonPath('data.0.mahasiswa.universitas', 'Telkom University');
    }

    public function test_penyedia_bisa_mengunduh_cv_pelamar_sebagai_pdf(): void
    {
        $id = $this->lamar()->json('data.id');

        Sanctum::actingAs($this->penyediaUser);
        $res = $this->get("/api/penyedia/lamaran/$id/cv", ['Accept' => 'application/json']);

        $res->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('CV_mhs_satu.pdf', $res->headers->get('Content-Disposition'));
    }

    public function test_penyedia_lain_tidak_bisa_mengunduh_cv(): void
    {
        $id = $this->lamar()->json('data.id');

        Sanctum::actingAs(PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Lain'])->user);
        $this->getJson("/api/penyedia/lamaran/$id/cv")->assertNotFound();
    }

    public function test_cv_lamaran_dibatalkan_tidak_bisa_diunduh(): void
    {
        $id = $this->lamar()->json('data.id');
        $this->deleteJson("/api/mahasiswa/lamaran/$id")->assertOk();

        Sanctum::actingAs($this->penyediaUser);
        $this->getJson("/api/penyedia/lamaran/$id/cv")->assertNotFound();
    }

    public function test_mahasiswa_tidak_bisa_mengunduh_cv_lewat_endpoint_penyedia(): void
    {
        $id = $this->lamar()->json('data.id');

        $this->getJson("/api/penyedia/lamaran/$id/cv")->assertForbidden();
    }

    public function test_halaman_pelamar_mitra_bisa_dibuka_pemilik_lowongan(): void
    {
        $this->actingAs($this->penyediaUser)
            ->get("/penyedia/lowongan/{$this->lowongan->id}/pelamar")
            ->assertOk()
            ->assertSee('Backend Intern');
    }

    public function test_halaman_pelamar_mitra_404_untuk_penyedia_lain(): void
    {
        $lain = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Lain'])->user;

        $this->actingAs($lain)
            ->get("/penyedia/lowongan/{$this->lowongan->id}/pelamar")
            ->assertNotFound();
    }

    // ───────── Pembaruan status lamaran oleh penyedia ─────────

    public function test_penyedia_bisa_mengubah_status_lamaran_dan_mengunci_edit_mahasiswa(): void
    {
        $id = $this->lamar(['surat_lamaran' => 'Surat awal'])->json('data.id');
        $uriStatus = "/api/penyedia/lamaran/$id/status";

        Sanctum::actingAs($this->penyediaUser);
        $this->patchJson($uriStatus, ['status_lamaran' => Lamaran::STATUS_DITINJAU])
            ->assertOk()
            ->assertJsonPath('data.status_lamaran', Lamaran::STATUS_DITINJAU);

        // Setelah Ditinjau, mahasiswa tidak bisa lagi mengedit atau membatalkan lamaran
        Sanctum::actingAs($this->mhsUser);
        $this->putJson("/api/mahasiswa/lamaran/$id", ['surat_lamaran' => 'Revisi'])->assertStatus(422);
        $this->deleteJson("/api/mahasiswa/lamaran/$id")->assertStatus(422);

        // Penyedia melanjutkan keputusan akhir menjadi Diterima disertai catatan feedback opsional
        $feedback = 'Selamat! Silakan hadir wawancara teknis Senin pukul 10.00 WIB.';
        Sanctum::actingAs($this->penyediaUser);
        $this->patchJson($uriStatus, [
            'status_lamaran'   => Lamaran::STATUS_DITERIMA,
            'catatan_penyedia' => $feedback,
        ])
            ->assertOk()
            ->assertJsonPath('data.status_lamaran', Lamaran::STATUS_DITERIMA)
            ->assertJsonPath('data.catatan_penyedia', $feedback);

        $this->assertDatabaseHas('lamaran', [
            'id'               => $id,
            'status_lamaran'   => Lamaran::STATUS_DITERIMA,
            'catatan_penyedia' => $feedback,
        ]);

        // Feedback juga ikut terkirim di endpoint riwayat lamaran mahasiswa
        Sanctum::actingAs($this->mhsUser);
        $this->getJson('/api/mahasiswa/lamaran')
            ->assertOk()
            ->assertJsonPath('data.0.catatan_penyedia', $feedback);
    }

    public function test_ubah_status_lamaran_menolak_nilai_tidak_valid_dan_akses_tidak_sah(): void
    {
        $id = $this->lamar()->json('data.id');
        $uriStatus = "/api/penyedia/lamaran/$id/status";

        // Mahasiswa dilarang mengakses endpoint penyedia
        Sanctum::actingAs($this->mhsUser);
        $this->patchJson($uriStatus, ['status_lamaran' => Lamaran::STATUS_DITERIMA])
            ->assertForbidden();

        // Penyedia lain tidak boleh mengubah status pelamar lowongan mitra lain
        $penyediaLain = PenyediaProfileFactory::new()->create(['nama_organisasi' => 'PT Mitra Lain'])->user;
        Sanctum::actingAs($penyediaLain);
        $this->patchJson($uriStatus, ['status_lamaran' => Lamaran::STATUS_DITERIMA])
            ->assertNotFound();

        // Nilai status di luar daftar resmi penyedia (mis. Dibatalkan / sembarang) ditolak 422
        Sanctum::actingAs($this->penyediaUser);
        $this->patchJson($uriStatus, ['status_lamaran' => Lamaran::STATUS_DIBATALKAN])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status_lamaran');
    }

    // ───────── Pengujian state LamaranFactory ─────────

    public function test_lamaran_factory_mendukung_seluruh_state_status_dan_feedback(): void
    {
        $default = Lamaran::factory()->create();
        $this->assertSame(Lamaran::STATUS_TERKIRIM, $default->status_lamaran);
        $this->assertNull($default->catatan_penyedia);
        $this->assertNull($default->cvUrl());

        $ditinjau = Lamaran::factory()->ditinjau()->denganSnapshotCv('lamaran_cv/uji.pdf')->create();
        $this->assertSame(Lamaran::STATUS_DITINJAU, $ditinjau->status_lamaran);
        $this->assertNotNull($ditinjau->cvUrl());

        $diterima = Lamaran::factory()->diterima('Selamat bergabung!')->create();
        $this->assertSame(Lamaran::STATUS_DITERIMA, $diterima->status_lamaran);
        $this->assertSame('Selamat bergabung!', $diterima->catatan_penyedia);

        $ditolak = Lamaran::factory()->ditolak('Slot magang sudah terpenuhi.')->create();
        $this->assertSame(Lamaran::STATUS_DITOLAK, $ditolak->status_lamaran);
        $this->assertSame('Slot magang sudah terpenuhi.', $ditolak->catatan_penyedia);

        $dibatalkan = Lamaran::factory()
            ->denganCatatan('Catatan lama')
            ->denganSnapshotCv('lamaran_cv/lama.pdf')
            ->dibatalkan()
            ->create();
        $this->assertSame(Lamaran::STATUS_DIBATALKAN, $dibatalkan->status_lamaran);
        $this->assertNull($dibatalkan->cv_snapshot_path);
        $this->assertNull($dibatalkan->catatan_penyedia);
    }
}
