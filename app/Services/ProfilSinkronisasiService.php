<?php

namespace App\Services;

use App\Models\Lowongan;
use App\Models\MahasiswaProfile;
use Illuminate\Support\Facades\Storage;

/**
 * Service untuk sinkronisasi preferensi profil mahasiswa (keahlian & ketersediaan waktu)
 * dengan lowongan kerja serta validasi kelengkapan profil wajib sebelum melamar (PBI-22).
 */
class ProfilSinkronisasiService
{
    /**
     * Daftar kolom profil wajib yang harus dilengkapi mahasiswa sebelum melamar.
     */
    private const KOLOM_PROFIL_WAJIB = [
        'nama_lengkap'       => 'Nama Lengkap',
        'nim'                => 'NIM',
        'universitas'        => 'Universitas',
        'program_studi'      => 'Program Studi',
        'keahlian'           => 'Keahlian / Skill',
        'ketersediaan_waktu' => 'Ketersediaan Waktu Kerja',
        'cv_file_path'       => 'Dokumen CV (PDF)',
    ];

    /**
     * Mengevaluasi kelengkapan profil wajib mahasiswa sebelum mengajukan lamaran.
     *
     * @return array{
     *   lengkap: bool,
     *   terisi: int,
     *   total: int,
     *   persentase: int,
     *   kekurangan: list<array{key: string, label: string}>,
     *   pesan: string|null
     * }
     */
    public function evaluasiKelengkapanProfilWajib(MahasiswaProfile $profile, bool $cekFileFisikCv = false): array
    {
        $kekurangan = [];

        foreach (self::KOLOM_PROFIL_WAJIB as $key => $label) {
            if (!$this->isFieldTerisi($profile, $key, $cekFileFisikCv)) {
                $kekurangan[] = [
                    'key'   => $key,
                    'label' => $label,
                ];
            }
        }

        $total  = count(self::KOLOM_PROFIL_WAJIB);
        $terisi = $total - count($kekurangan);
        $lengkap = count($kekurangan) === 0;

        $pesan = null;
        if (!$lengkap) {
            $daftarLabel = implode(', ', array_column($kekurangan, 'label'));
            $pesan = 'Lengkapi profil wajib Anda terlebih dahulu sebelum melamar: ' . $daftarLabel . '.';
        }

        return [
            'lengkap'    => $lengkap,
            'terisi'     => $terisi,
            'total'      => $total,
            'persentase' => (int) round(($terisi / $total) * 100),
            'kekurangan' => $kekurangan,
            'pesan'      => $pesan,
        ];
    }

    /**
     * Menghitung ringkasan indikator kecocokan keahlian & ketersediaan jam kerja
     * mahasiswa terhadap sebuah lowongan.
     */
    public function hitungKecocokan(MahasiswaProfile $profile, Lowongan $lowongan): array
    {
        $keahlian = $this->hitungKecocokanKeahlian($profile, $lowongan);
        $waktu    = $this->hitungKecocokanWaktu($profile, $lowongan);

        return [
            'keahlian' => $keahlian,
            'waktu'    => $waktu,
        ];
    }

    /**
     * Menghitung indikator kecocokan keahlian mahasiswa dengan deskripsi/persyaratan lowongan.
     */
    public function hitungKecocokanKeahlian(MahasiswaProfile $profile, Lowongan $lowongan): array
    {
        $skills = $this->parseKeahlian($profile->keahlian);

        if ($skills === []) {
            return [
                'status'        => 'belum_diisi',
                'label'         => 'Keahlian profil belum diisi',
                'persentase'    => 0,
                'skill_cocok'   => [],
                'jumlah_cocok'  => 0,
                'total_skill'   => 0,
            ];
        }

        $haystack = $this->gabungTeksLowongan($lowongan);
        $cocok = [];

        foreach ($skills as $skill) {
            if ($this->teksMengandungSkill($haystack, $skill)) {
                $cocok[] = $skill;
            }
        }

        $jumlahCocok = count($cocok);
        $totalSkill  = count($skills);
        $persentase  = (int) round(($jumlahCocok / $totalSkill) * 100);

        $status = 'tidak_cocok';
        $label  = 'Belum ada keahlian yang cocok';

        if ($jumlahCocok > 0) {
            $status = ($jumlahCocok >= 2 || $persentase >= 50) ? 'cocok' : 'sebagian_cocok';
            $label  = $jumlahCocok . ' keahlian cocok';
        }

        return [
            'status'        => $status,
            'label'         => $label,
            'persentase'    => $persentase,
            'skill_cocok'   => $cocok,
            'jumlah_cocok'  => $jumlahCocok,
            'total_skill'   => $totalSkill,
        ];
    }

    /**
     * Menghitung indikator kecocokan ketersediaan waktu mahasiswa dengan jam kerja lowongan.
     */
    public function hitungKecocokanWaktu(MahasiswaProfile $profile, Lowongan $lowongan): array
    {
        $waktuMhs      = trim((string) $profile->ketersediaan_waktu);
        $waktuLowongan = trim((string) $lowongan->waktu_kerja);

        if ($waktuMhs === '') {
            return [
                'status'          => 'belum_diisi',
                'cocok'           => false,
                'label'           => 'Ketersediaan waktu belum diisi',
                'waktu_mahasiswa' => null,
                'waktu_lowongan'  => $waktuLowongan !== '' ? $waktuLowongan : null,
            ];
        }

        if ($waktuLowongan === '' || $this->mengandungFleksibel($waktuLowongan) || $this->mengandungFleksibel($waktuMhs)) {
            return [
                'status'          => 'sesuai',
                'cocok'           => true,
                'label'           => 'Jadwal fleksibel / sesuai',
                'waktu_mahasiswa' => $waktuMhs,
                'waktu_lowongan'  => $waktuLowongan !== '' ? $waktuLowongan : 'Fleksibel',
            ];
        }

        $jamMhs      = $this->ekstrakRentangJam($waktuMhs);
        $jamLowongan = $this->ekstrakRentangJam($waktuLowongan);

        if ($jamMhs !== null && $jamLowongan !== null) {
            $sesuai = $jamMhs['max'] >= $jamLowongan['min'];

            return [
                'status'          => $sesuai ? 'sesuai' : 'perlu_penyesuaian',
                'cocok'           => $sesuai,
                'label'           => $sesuai ? 'Jam kerja sesuai' : 'Jam kerja perlu penyesuaian',
                'waktu_mahasiswa' => $waktuMhs,
                'waktu_lowongan'  => $waktuLowongan,
            ];
        }

        $cocokKataKunci = $this->adaKesamaanKataJadwal($waktuMhs, $waktuLowongan);

        return [
            'status'          => $cocokKataKunci ? 'sesuai' : 'periksa_jadwal',
            'cocok'           => $cocokKataKunci,
            'label'           => $cocokKataKunci ? 'Jadwal kerja sesuai' : 'Periksa kesesuaian jadwal',
            'waktu_mahasiswa' => $waktuMhs,
            'waktu_lowongan'  => $waktuLowongan,
        ];
    }

    /**
     * Memecah string keahlian yang dipisahkan koma/titik koma menjadi array unik.
     *
     * @return list<string>
     */
    public function parseKeahlian(?string $keahlian): array
    {
        if (empty($keahlian)) {
            return [];
        }

        $items = preg_split('/[,;]+/', $keahlian) ?: [];
        $hasil = [];
        $terlihat = [];

        foreach ($items as $item) {
            $bersih = trim($item);
            $kunci  = strtolower($bersih);

            if ($bersih !== '' && !isset($terlihat[$kunci])) {
                $terlihat[$kunci] = true;
                $hasil[] = $bersih;
            }
        }

        return $hasil;
    }

    private function isFieldTerisi(MahasiswaProfile $profile, string $key, bool $cekFileFisikCv): bool
    {
        $nilai = $profile->getAttribute($key);
        $terisi = is_string($nilai) ? trim($nilai) !== '' : !empty($nilai);

        if (!$terisi) {
            return false;
        }

        if ($key === 'cv_file_path' && $cekFileFisikCv) {
            return Storage::disk('public')->exists((string) $nilai);
        }

        return true;
    }

    private function gabungTeksLowongan(Lowongan $lowongan): string
    {
        $kategori = $lowongan->relationLoaded('kategori') ? ($lowongan->kategori?->nama_kategori ?? '') : '';

        return implode(' ', array_filter([
            $lowongan->judul_posisi,
            $lowongan->persyaratan,
            $lowongan->deskripsi,
            $kategori,
        ]));
    }

    private function teksMengandungSkill(string $haystack, string $skill): bool
    {
        $pola = '/(?<![\p{L}\p{N}])' . preg_quote($skill, '/') . '(?![\p{L}\p{N}])/iu';

        return preg_match($pola, $haystack) === 1;
    }

    private function mengandungFleksibel(string $teks): bool
    {
        return (bool) preg_match('/\b(fleksibel|flexible|bebas)\b/i', $teks);
    }

    /**
     * Mengekstrak perkiraan jam kerja mingguan (mis. "15-20 jam/minggu" atau "Full time").
     *
     * @return array{min: int, max: int}|null
     */
    private function ekstrakRentangJam(string $teks): ?array
    {
        if (preg_match('/(\d+)\s*[-–s\/d]+\s*(\d+)\s*jam/i', $teks, $m)) {
            return ['min' => (int) $m[1], 'max' => (int) $m[2]];
        }

        if (preg_match('/(\d+)\s*jam/i', $teks, $m)) {
            $jam = (int) $m[1];
            return ['min' => $jam, 'max' => $jam];
        }

        if (preg_match('/\bfull[\s\-]?time\b/i', $teks)) {
            return ['min' => 40, 'max' => 40];
        }

        return null;
    }

    private function adaKesamaanKataJadwal(string $waktuMhs, string $waktuLowongan): bool
    {
        $kataKunci = [
            'pagi', 'siang', 'sore', 'malam',
            'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu',
            'weekend', 'akhir pekan', 'paruh waktu', 'part time', 'part-time',
        ];

        $mhsLower = strtolower($waktuMhs);
        $jobLower = strtolower($waktuLowongan);

        foreach ($kataKunci as $kata) {
            if (str_contains($mhsLower, $kata) && str_contains($jobLower, $kata)) {
                return true;
            }
        }

        return false;
    }
}
