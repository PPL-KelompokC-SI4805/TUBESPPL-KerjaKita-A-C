<?php

namespace Tests\Unit;

use App\Models\Lowongan;
use App\Models\MahasiswaProfile;
use App\Services\ProfilSinkronisasiService;
use PHPUnit\Framework\TestCase;

class ProfilSinkronisasiServiceTest extends TestCase
{
    private ProfilSinkronisasiService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ProfilSinkronisasiService();
    }

    public function test_evaluasi_kelengkapan_profil_lengkap(): void
    {
        $profile = new MahasiswaProfile([
            'nama_lengkap'       => 'Renjiro Athaya',
            'nim'                => '102022400199',
            'universitas'        => 'Telkom University',
            'program_studi'      => 'Sistem Informasi',
            'keahlian'           => 'Laravel, React, MySQL',
            'ketersediaan_waktu' => '20 jam/minggu',
            'cv_file_path'       => 'cv/cv_1.pdf',
        ]);

        $hasil = $this->service->evaluasiKelengkapanProfilWajib($profile);

        $this->assertTrue($hasil['lengkap']);
        $this->assertSame(100, $hasil['persentase']);
        $this->assertEmpty($hasil['kekurangan']);
        $this->assertNull($hasil['pesan']);
    }

    public function test_evaluasi_kelengkapan_profil_mendeteksi_kolom_kosong(): void
    {
        $profile = new MahasiswaProfile([
            'nama_lengkap' => 'Renjiro Athaya',
            'cv_file_path' => 'cv/cv_1.pdf',
        ]);

        $hasil = $this->service->evaluasiKelengkapanProfilWajib($profile);

        $this->assertFalse($hasil['lengkap']);
        $this->assertSame(2, $hasil['terisi']);
        $this->assertSame(7, $hasil['total']);
        $this->assertNotNull($hasil['pesan']);

        $keys = array_column($hasil['kekurangan'], 'key');
        $this->assertContains('nim', $keys);
        $this->assertContains('keahlian', $keys);
        $this->assertContains('ketersediaan_waktu', $keys);
    }

    public function test_kecocokan_keahlian_mendeteksi_skill_yang_relevan(): void
    {
        $profile = new MahasiswaProfile([
            'keahlian'           => 'React, Tailwind, Laravel',
            'ketersediaan_waktu' => '20 jam/minggu',
        ]);

        $lowongan = new Lowongan([
            'judul_posisi' => 'Frontend Developer Intern',
            'deskripsi'    => 'Pengembangan web menggunakan React.js dan Tailwind CSS.',
            'persyaratan'  => 'Menguasai HTML, CSS, JavaScript.',
            'waktu_kerja'  => '15-20 Jam/Minggu',
        ]);

        $hasil = $this->service->hitungKecocokan($profile, $lowongan);

        $this->assertSame('cocok', $hasil['keahlian']['status']);
        $this->assertSame(['React', 'Tailwind'], $hasil['keahlian']['skill_cocok']);
        $this->assertSame(2, $hasil['keahlian']['jumlah_cocok']);
        $this->assertTrue($hasil['waktu']['cocok']);
        $this->assertSame('sesuai', $hasil['waktu']['status']);
    }

    public function test_kecocokan_waktu_menandai_perlu_penyesuaian_jika_jam_kurang(): void
    {
        $profile = new MahasiswaProfile([
            'keahlian'           => 'PHP',
            'ketersediaan_waktu' => '10 jam/minggu',
        ]);

        $lowongan = new Lowongan([
            'judul_posisi' => 'Backend Intern',
            'deskripsi'    => 'Membuat API',
            'waktu_kerja'  => '20-25 Jam/Minggu',
        ]);

        $waktu = $this->service->hitungKecocokanWaktu($profile, $lowongan);

        $this->assertFalse($waktu['cocok']);
        $this->assertSame('perlu_penyesuaian', $waktu['status']);
    }

    public function test_kecocokan_saat_keahlian_dan_waktu_belum_diisi(): void
    {
        $profile = new MahasiswaProfile();
        $lowongan = new Lowongan([
            'judul_posisi' => 'UI/UX Designer',
            'waktu_kerja'  => '20 Jam/Minggu',
        ]);

        $hasil = $this->service->hitungKecocokan($profile, $lowongan);

        $this->assertSame('belum_diisi', $hasil['keahlian']['status']);
        $this->assertSame('belum_diisi', $hasil['waktu']['status']);
        $this->assertFalse($hasil['waktu']['cocok']);
    }
}
