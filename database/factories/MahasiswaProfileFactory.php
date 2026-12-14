<?php

namespace Database\Factories;

use App\Models\MahasiswaProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy untuk profil mahasiswa.
 *
 * Model MahasiswaProfile tidak memakai trait HasFactory, sehingga factory ini
 * dipanggil langsung lewat kelasnya:
 *   MahasiswaProfileFactory::new()->create();
 *   MahasiswaProfileFactory::new()->lengkap()->create();
 *
 * Secara default factory ini juga membuat User ber-role "mahasiswa".
 *
 * @extends Factory<MahasiswaProfile>
 */
class MahasiswaProfileFactory extends Factory
{
    protected $model = MahasiswaProfile::class;

    /**
     * State default: profil dasar seperti hasil registrasi (nama, NIM, kampus, prodi).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'       => User::factory()->state(['role' => 'mahasiswa']),
            'nama_lengkap'  => fake()->name(),
            'nim'           => fake()->unique()->numerify('1020224#####'),
            'universitas'   => fake()->randomElement([
                'Telkom University',
                'Universitas Indonesia',
                'Institut Teknologi Bandung',
                'Universitas Gadjah Mada',
            ]),
            'program_studi' => fake()->randomElement([
                'Sistem Informasi',
                'Informatika',
                'Desain Komunikasi Visual',
                'Manajemen Bisnis',
            ]),
            'semester'      => fake()->numberBetween(1, 8),
        ];
    }

    /**
     * Profil yang seluruh kolom kelengkapan dashboard sudah terisi.
     */
    public function lengkap(): static
    {
        return $this->state(fn () => [
            'fakultas'            => 'Fakultas Rekayasa Industri',
            'jenjang'             => 'S1',
            'domisili'            => fake()->randomElement(['Bandung', 'Jakarta', 'Surabaya']),
            'keahlian'            => 'Laravel, PHP, MySQL, Figma, Git',
            'ketersediaan_waktu'  => '20 Jam/Minggu',
            'bio'                 => fake()->sentence(12),
            'cv_file_path'        => 'cv/cv_dummy.pdf',
            'transkrip_file_path' => 'transkrip/transkrip_dummy.pdf',
            'portfolio_url'       => 'https://github.com/' . fake()->userName(),
        ]);
    }

    /**
     * Profil yang sudah mengunggah CV (path saja, file fisik dibuat di test).
     */
    public function denganCv(string $path = 'cv/cv_dummy.pdf'): static
    {
        return $this->state(fn () => ['cv_file_path' => $path]);
    }

    /**
     * Profil yang sudah mengunggah transkrip nilai.
     */
    public function denganTranskrip(string $path = 'transkrip/transkrip_dummy.pdf'): static
    {
        return $this->state(fn () => ['transkrip_file_path' => $path]);
    }

    /**
     * Profil kosong: hanya nama lengkap (kolom wajib di database).
     */
    public function kosong(): static
    {
        return $this->state(fn () => [
            'nim'           => null,
            'universitas'   => null,
            'program_studi' => null,
            'semester'      => null,
        ]);
    }
}
