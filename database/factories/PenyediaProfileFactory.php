<?php

namespace Database\Factories;

use App\Models\PenyediaProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy untuk profil organisasi penyedia (mitra).
 *
 * Model PenyediaProfile tidak memakai trait HasFactory, sehingga factory ini
 * dipanggil langsung lewat kelasnya:
 *   PenyediaProfileFactory::new()->create();
 *   PenyediaProfileFactory::new()->terverifikasi()->create();
 *
 * Secara default factory ini juga membuat User ber-role "penyedia".
 *
 * @extends Factory<PenyediaProfile>
 */
class PenyediaProfileFactory extends Factory
{
    protected $model = PenyediaProfile::class;

    /**
     * State default profil penyedia.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'         => User::factory()->state(['role' => 'penyedia']),
            'nama_organisasi' => 'PT ' . fake()->unique()->company(),
            'bidang_usaha'    => fake()->randomElement([
                'Perangkat Lunak',
                'Konsultan Bisnis',
                'Agensi Kreatif',
                'Keuangan',
                'Pendidikan',
            ]),
            'deskripsi'       => fake()->paragraph(),
            'alamat'          => fake()->streetAddress(),
            'kota'            => fake()->randomElement(['Bandung', 'Jakarta', 'Surabaya', 'Yogyakarta']),
            'website'         => 'https://' . fake()->unique()->domainName(),
            'kontak'          => fake()->numerify('08##########'),
            'logo_path'       => null,
        ];
    }

    /**
     * Profil penyedia yang sudah diverifikasi admin.
     */
    public function terverifikasi(): static
    {
        return $this->state(fn () => [
            'status_verifikasi' => 'verified',
            'verified_at'       => now(),
        ]);
    }

    /**
     * Profil penyedia minimal: hanya nama organisasi (seperti saat baru registrasi).
     */
    public function minimal(): static
    {
        return $this->state(fn () => [
            'bidang_usaha' => null,
            'deskripsi'    => null,
            'alamat'       => null,
            'kota'         => null,
            'website'      => null,
            'kontak'       => null,
        ]);
    }

    /**
     * Profil penyedia yang sudah memiliki logo.
     */
    public function denganLogo(string $path = 'logo/logo_dummy.png'): static
    {
        return $this->state(fn () => ['logo_path' => $path]);
    }
}
