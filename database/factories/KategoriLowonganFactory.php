<?php

namespace Database\Factories;

use App\Models\KategoriLowongan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory data dummy untuk tabel kategori_lowongan.
 *
 * Contoh:
 *   KategoriLowongan::factory()->create();
 *   KategoriLowongan::factory()->bernama('Desain')->create();
 *
 * @extends Factory<KategoriLowongan>
 */
class KategoriLowonganFactory extends Factory
{
    protected $model = KategoriLowongan::class;

    /**
     * Daftar nama kategori yang realistis untuk platform KerjaKita.
     */
    private const NAMA_KATEGORI = [
        'Teknologi Informasi',
        'Desain',
        'Bisnis dan Manajemen',
        'Pemasaran',
        'Keuangan',
        'Pendidikan',
        'Administrasi',
        'Komunikasi',
        'Data Analytics',
        'Content Writing',
    ];

    /**
     * State default kategori lowongan.
     *
     * Slug diberi sufiks unik agar tidak bentrok saat membuat banyak data sekaligus.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nama = fake()->randomElement(self::NAMA_KATEGORI);

        return [
            'nama_kategori' => $nama,
            'slug'          => Str::slug($nama) . '-' . fake()->unique()->numberBetween(1, 99999),
        ];
    }

    /**
     * Kategori dengan nama tertentu dan slug yang diturunkan dari nama tersebut.
     */
    public function bernama(string $nama): static
    {
        return $this->state(fn () => [
            'nama_kategori' => $nama,
            'slug'          => Str::slug($nama),
        ]);
    }
}
