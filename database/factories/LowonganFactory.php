<?php

namespace Database\Factories;

use App\Models\KategoriLowongan;
use App\Models\Lowongan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy untuk tabel lowongan.
 *
 * Contoh:
 *   Lowongan::factory()->create();
 *   Lowongan::factory()->ditutup()->create();
 *   Lowongan::factory()->magang()->remote()->create();
 *
 * Secara default factory ini membuat PenyediaProfile dan KategoriLowongan baru.
 *
 * @extends Factory<Lowongan>
 */
class LowonganFactory extends Factory
{
    protected $model = Lowongan::class;

    /**
     * Daftar posisi yang realistis untuk mahasiswa.
     */
    private const POSISI = [
        'Backend Developer Intern',
        'Frontend Developer Intern',
        'UI/UX Designer Part-time',
        'Data Analyst Freelance',
        'Social Media Specialist Freelance',
        'QA Engineering Intern',
        'Content Writer Paruh Waktu',
        'Mobile App Developer Intern',
    ];

    /**
     * State default lowongan aktif.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'penyedia_id'               => PenyediaProfileFactory::new(),
            'kategori_id'               => KategoriLowongan::factory(),
            'judul_posisi'              => fake()->randomElement(self::POSISI),
            'jenis_pekerjaan'           => fake()->randomElement(['magang', 'freelance', 'paruh_waktu']),
            'tipe_lokasi'               => fake()->randomElement(['onsite', 'remote', 'hybrid']),
            'lokasi_kota'               => fake()->randomElement(['Bandung', 'Jakarta', 'Surabaya', 'Yogyakarta']),
            'waktu_kerja'               => fake()->randomElement(['20 Jam/Minggu', 'Fleksibel', 'Senin - Jumat']),
            'tanggal_mulai_pendaftaran' => now()->toDateString(),
            'tanggal_deadline'          => now()->addDays(fake()->numberBetween(7, 60))->toDateString(),
            'deskripsi'                 => fake()->paragraph(),
            'persyaratan'               => fake()->sentence(10),
            'kompensasi'                => 'Rp ' . number_format(fake()->numberBetween(1, 5) * 1000000, 0, ',', '.') . ' / bln',
            'status_aktif'              => true,
        ];
    }

    /**
     * Lowongan yang sudah ditutup oleh penyedia.
     */
    public function ditutup(): static
    {
        return $this->state(fn () => ['status_aktif' => false]);
    }

    /**
     * Lowongan berjenis magang.
     */
    public function magang(): static
    {
        return $this->state(fn () => ['jenis_pekerjaan' => 'magang']);
    }

    /**
     * Lowongan berjenis freelance.
     */
    public function freelance(): static
    {
        return $this->state(fn () => ['jenis_pekerjaan' => 'freelance']);
    }

    /**
     * Lowongan berjenis paruh waktu.
     */
    public function paruhWaktu(): static
    {
        return $this->state(fn () => ['jenis_pekerjaan' => 'paruh_waktu']);
    }

    /**
     * Lowongan yang dikerjakan secara remote.
     */
    public function remote(): static
    {
        return $this->state(fn () => ['tipe_lokasi' => 'remote']);
    }

    /**
     * Lowongan yang dikerjakan di lokasi (onsite).
     */
    public function onsite(): static
    {
        return $this->state(fn () => ['tipe_lokasi' => 'onsite']);
    }
}